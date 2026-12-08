<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherApplication;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Alur pengajuan guru: mengampu mapel di kelas tertentu dan/atau menjadi wali kelas.
 * Pengajuan baru berlaku setelah disetujui admin; persetujuan membuat penugasan
 * mengajar (semester aktif) atau menetapkan wali kelas.
 */
class TeacherApplicationService
{
    /**
     * Buat pengajuan mengajar untuk setiap pasangan mapel x kelas yang masuk akal
     * (mapel kejuruan hanya dipasangkan dengan kelas program keahliannya), plus
     * pengajuan wali kelas bila diminta. Pasangan yang sudah diajukan/disetujui dilewati.
     *
     * @return Collection<int, TeacherApplication>
     */
    public function submit(Teacher $teacher, array $subjectIds, array $classroomIds, ?int $homeroomClassroomId = null, ?string $note = null): Collection
    {
        $subjects = Subject::whereIn('id', $subjectIds)->get();
        $classrooms = Classroom::whereIn('id', $classroomIds)->get();
        $semester = Semester::current();
        $created = collect();

        DB::transaction(function () use ($teacher, $subjects, $classrooms, $homeroomClassroomId, $note, $semester, $created) {
            foreach ($subjects as $subject) {
                foreach ($classrooms as $classroom) {
                    if (! self::pairMakesSense($subject, $classroom)) {
                        continue;
                    }

                    $alreadyAsked = TeacherApplication::where('teacher_id', $teacher->id)
                        ->where('type', 'mengajar')->where('subject_id', $subject->id)->where('classroom_id', $classroom->id)
                        ->whereIn('status', ['pending', 'approved'])->exists();
                    $alreadyTeaching = $semester && TeachingAssignment::where('teacher_id', $teacher->id)
                        ->where('subject_id', $subject->id)->where('classroom_id', $classroom->id)
                        ->where('semester_id', $semester->id)->exists();

                    if ($alreadyAsked || $alreadyTeaching) {
                        continue;
                    }

                    $created->push(TeacherApplication::create([
                        'teacher_id' => $teacher->id,
                        'type' => 'mengajar',
                        'subject_id' => $subject->id,
                        'classroom_id' => $classroom->id,
                        'status' => 'pending',
                        'note' => $note,
                    ]));
                }
            }

            if ($homeroomClassroomId) {
                $exists = TeacherApplication::where('teacher_id', $teacher->id)->where('type', 'wali_kelas')
                    ->where('classroom_id', $homeroomClassroomId)->whereIn('status', ['pending', 'approved'])->exists();
                $isHomeroom = Classroom::whereKey($homeroomClassroomId)->where('homeroom_teacher_id', $teacher->id)->exists();

                if (! $exists && ! $isHomeroom) {
                    $created->push(TeacherApplication::create([
                        'teacher_id' => $teacher->id,
                        'type' => 'wali_kelas',
                        'classroom_id' => $homeroomClassroomId,
                        'status' => 'pending',
                        'note' => $note,
                    ]));
                }
            }
        });

        if ($created->isNotEmpty()) {
            AppNotification::send(
                User::where('role', 'admin')->where('is_active', true)->pluck('id'),
                'Pengajuan baru dari '.$teacher->name,
                $created->count().' pengajuan (mengajar/wali kelas) menunggu keputusan Anda.',
                'sistem',
                '/admin/persetujuan'
            );
        }

        return $created;
    }

    /** Mapel umum boleh di kelas mana pun; mapel kejuruan hanya di kelas program keahliannya. */
    public static function pairMakesSense(Subject $subject, Classroom $classroom): bool
    {
        return $subject->study_program_id === null || (int) $subject->study_program_id === (int) $classroom->study_program_id;
    }

    /**
     * Penjelasan bila pengajuan tidak dapat disetujui apa adanya (mis. mapel di kelas
     * itu sudah diajar guru lain), atau null bila aman disetujui.
     */
    public function conflict(TeacherApplication $application): ?string
    {
        $semester = Semester::current();

        if ($application->type === 'mengajar') {
            if (! $semester) {
                return 'Belum ada semester aktif. Atur di menu Tahun Ajaran.';
            }
            $other = TeachingAssignment::with('teacher')
                ->where('subject_id', $application->subject_id)
                ->where('classroom_id', $application->classroom_id)
                ->where('semester_id', $semester->id)
                ->where('teacher_id', '!=', $application->teacher_id)
                ->first();

            return $other ? 'Sudah diajar oleh '.$other->teacher?->name.' pada semester ini.' : null;
        }

        $classroom = $application->classroom;
        if ($classroom && $classroom->homeroom_teacher_id && (int) $classroom->homeroom_teacher_id !== (int) $application->teacher_id) {
            return 'Kelas ini sudah memiliki wali kelas: '.($classroom->homeroomTeacher?->name ?? '-');
        }

        $otherClass = Classroom::where('homeroom_teacher_id', $application->teacher_id)
            ->where('academic_year_id', $classroom?->academic_year_id)
            ->where('id', '!=', $application->classroom_id)
            ->first();
        if ($otherClass) {
            return 'Guru ini sudah menjadi wali kelas '.$otherClass->name.' pada tahun ajaran yang sama.';
        }

        return null;
    }

    /** Setujui satu pengajuan. Melempar RuntimeException bila bentrok. */
    public function approve(TeacherApplication $application, User $admin, ?string $adminNote = null): void
    {
        if ($application->status === 'approved') {
            return;
        }
        if ($reason = $this->conflict($application)) {
            throw new RuntimeException($reason);
        }

        DB::transaction(function () use ($application, $admin, $adminNote) {
            $teacher = $application->teacher;

            if ($application->type === 'mengajar') {
                $ta = TeachingAssignment::firstOrCreate([
                    'teacher_id' => $teacher->id,
                    'subject_id' => $application->subject_id,
                    'classroom_id' => $application->classroom_id,
                    'semester_id' => Semester::current()->id,
                ]);
                if ($ta->wasRecentlyCreated) {
                    $ta->applyDefaultComponents();
                }
            } else {
                $application->classroom->update(['homeroom_teacher_id' => $teacher->id]);
                $teacher->syncRole();
            }

            $application->update([
                'status' => 'approved',
                'admin_note' => $adminNote,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        });
    }

    public function reject(TeacherApplication $application, User $admin, ?string $adminNote = null): void
    {
        $application->update([
            'status' => 'rejected',
            'admin_note' => $adminNote,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Proses keputusan admin untuk sekumpulan pengajuan sekaligus.
     *
     * @param  array<int, string>  $decisions  [application_id => 'approve'|'reject'|'skip']
     * @return array{approved:int, rejected:int, failed:array<int,string>}
     */
    public function decide(Teacher $teacher, array $decisions, User $admin, ?string $adminNote = null): array
    {
        $result = ['approved' => 0, 'rejected' => 0, 'failed' => []];
        $applications = TeacherApplication::with(['subject', 'classroom.homeroomTeacher', 'teacher.user'])
            ->where('teacher_id', $teacher->id)
            ->whereIn('id', array_keys($decisions))
            ->where('status', 'pending')
            ->get();

        foreach ($applications as $application) {
            $decision = $decisions[$application->id] ?? 'skip';
            try {
                if ($decision === 'approve') {
                    $this->approve($application, $admin, $adminNote);
                    $result['approved']++;
                } elseif ($decision === 'reject') {
                    $this->reject($application, $admin, $adminNote);
                    $result['rejected']++;
                }
            } catch (RuntimeException $e) {
                $result['failed'][$application->id] = $application->label.': '.$e->getMessage();
            }
        }

        if ($result['approved'] || $result['rejected']) {
            AppNotification::send(
                $teacher->user_id,
                'Pengajuan Anda telah ditinjau',
                $result['approved'].' disetujui, '.$result['rejected'].' ditolak.'.($adminNote ? ' Catatan: '.$adminNote : ''),
                'sistem',
                '/guru/pengajuan'
            );
        }

        return $result;
    }
}
