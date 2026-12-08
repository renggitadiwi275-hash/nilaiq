<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Grade;
use App\Models\GradeHistory;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Services\GradeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GradeController extends Controller
{
    use InteractsWithTeacher;

    public function edit(TeachingAssignment $teachingAssignment, GradeService $grades)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);
        $matrix = $grades->matrix($ta);

        $history = GradeHistory::with(['student:id,name', 'changer:id,name'])
            ->where('teaching_assignment_id', $ta->id)
            ->latest()->latest('id')
            ->limit(30)
            ->get();

        return view('guru.grades.edit', [
            'ta' => $ta,
            'matrix' => $matrix,
            'history' => $history,
            'stats' => GradeService::matrixStats($matrix),
            'ranges' => GradeService::predicateRanges((float) $ta->subject->kkm),
        ]);
    }

    public function update(Request $request, TeachingAssignment $teachingAssignment)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);

        if (! $ta->weightsValid()) {
            return back()->with('error', 'Total bobot komponen belum 100%. Atur komponen & bobot terlebih dahulu.');
        }

        $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['array'],
            'scores.*.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'scores.*.*.numeric' => 'Nilai harus berupa angka.',
            'scores.*.*.min' => 'Nilai minimal 0.',
            'scores.*.*.max' => 'Nilai maksimal 100.',
        ]);

        $studentIds = Student::where('classroom_id', $ta->classroom_id)->pluck('id')->all();
        $componentIds = $ta->components->pluck('id')->all();
        $componentNames = $ta->components->pluck('name', 'id');
        $existing = Grade::whereIn('assessment_component_id', $componentIds)->get()
            ->keyBy(fn ($g) => $g->student_id.'-'.$g->assessment_component_id);

        $changedStudents = [];
        $saved = 0;
        $userId = $request->user()->id;

        // Setiap perubahan dicatat ke riwayat (nilai lama -> nilai baru, oleh siapa, kapan).
        $log = function (int $studentId, int $componentId, ?float $old, ?float $new, string $action) use ($ta, $componentNames, $userId) {
            GradeHistory::create([
                'teaching_assignment_id' => $ta->id,
                'student_id' => $studentId,
                'assessment_component_id' => $componentId,
                'component_name' => (string) ($componentNames[$componentId] ?? 'Komponen'),
                'old_score' => $old,
                'new_score' => $new,
                'action' => $action,
                'changed_by' => $userId,
            ]);
        };

        DB::transaction(function () use ($request, $studentIds, $componentIds, $existing, $log, &$changedStudents, &$saved) {
            foreach ($request->input('scores', []) as $studentId => $row) {
                if (! in_array((int) $studentId, $studentIds, true) || ! is_array($row)) {
                    continue; // abaikan siswa di luar kelas penugasan
                }
                foreach ($row as $componentId => $value) {
                    if (! in_array((int) $componentId, $componentIds, true)) {
                        continue;
                    }
                    $key = $studentId.'-'.$componentId;
                    $current = $existing->get($key);

                    if ($value === null || $value === '') {
                        if ($current) {
                            $log((int) $studentId, (int) $componentId, (float) $current->score, null, 'hapus');
                            $current->delete();
                            $changedStudents[$studentId] = true;
                        }
                        continue;
                    }

                    $score = round((float) $value, 2);
                    if ($current && abs($current->score - $score) < 0.001) {
                        continue;
                    }

                    Grade::updateOrCreate(
                        ['student_id' => (int) $studentId, 'assessment_component_id' => (int) $componentId],
                        ['score' => $score, 'graded_by' => $request->user()->id]
                    );
                    $log((int) $studentId, (int) $componentId, $current ? (float) $current->score : null, $score, $current ? 'ubah' : 'input');
                    $changedStudents[$studentId] = true;
                    $saved++;
                }
            }
        });

        if ($changedStudents) {
            $userIds = Student::whereIn('id', array_keys($changedStudents))->pluck('user_id');
            AppNotification::send(
                $userIds,
                'Nilai '.$ta->subject->name.' diperbarui',
                'Guru telah memperbarui nilai '.$ta->subject->name.'. Lihat hasilnya di menu Nilai Saya.',
                'nilai',
                '/siswa/nilai'
            );
        }

        return redirect()->route('guru.grades.edit', $ta)->with(
            $changedStudents ? 'celebrate' : 'info',
            $changedStudents
                ? 'Nilai berhasil disimpan untuk '.count($changedStudents).' siswa. Nilai akhir & status ketuntasan dihitung otomatis.'
                : 'Tidak ada perubahan nilai.'
        );
    }
}
