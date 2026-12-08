<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\LearningDocument;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh (akun ber-email @demo.nilaiq.test dari DemoSeeder) agar tidak
 * tercampur dengan data asli: dapat dinonaktifkan sementara (bisa diaktifkan
 * kembali) atau dihapus permanen oleh admin dengan konfirmasi.
 * Kelas, mata pelajaran, dan program keahlian TIDAK ikut dihapus.
 */
class DemoDataService
{
    public function users()
    {
        return User::where('email', 'like', '%'.User::DEMO_DOMAIN);
    }

    public function stats(): array
    {
        $ids = $this->users()->pluck('id');

        return [
            'total' => $ids->count(),
            'active' => $this->users()->where('is_active', true)->count(),
            'teachers' => Teacher::whereIn('user_id', $ids)->count(),
            'students' => Student::whereIn('user_id', $ids)->count(),
        ];
    }

    public function setActive(bool $active): int
    {
        return $this->users()->update(['is_active' => $active]);
    }

    /** @return array{users:int, teachers:int, students:int, assignments:int} */
    public function purge(): array
    {
        $userIds = $this->users()->pluck('id');
        $teacherIds = Teacher::whereIn('user_id', $userIds)->pluck('id');
        $studentIds = Student::whereIn('user_id', $userIds)->pluck('id');
        $taIds = TeachingAssignment::whereIn('teacher_id', $teacherIds)->pluck('id');

        // Kumpulkan berkas terkait agar ikut dibersihkan dari penyimpanan.
        $privateFiles = collect()
            ->merge(Assignment::whereIn('teaching_assignment_id', $taIds)->whereNotNull('attachment_path')->pluck('attachment_path'))
            ->merge(AssignmentSubmission::where(fn ($q) => $q->whereIn('student_id', $studentIds)
                ->orWhereIn('assignment_id', Assignment::whereIn('teaching_assignment_id', $taIds)->select('id')))
                ->whereNotNull('file_path')->pluck('file_path'))
            ->merge(LearningDocument::whereIn('teaching_assignment_id', $taIds)->pluck('file_path'))
            ->filter()->unique();
        $publicFiles = collect()
            ->merge(User::whereIn('id', $userIds)->whereNotNull('avatar_path')->pluck('avatar_path'))
            ->merge(Student::whereIn('id', $studentIds)->whereNotNull('photo_path')->pluck('photo_path'))
            ->filter()->unique();

        $result = ['users' => $userIds->count(), 'teachers' => $teacherIds->count(), 'students' => $studentIds->count(), 'assignments' => $taIds->count()];

        DB::transaction(function () use ($userIds, $studentIds, $taIds) {
            TeachingAssignment::whereIn('id', $taIds)->delete();   // komponen, nilai, tugas, remedial ikut terhapus (cascade)
            Student::whereIn('id', $studentIds)->delete();         // nilai, pengumpulan, rapor, catatan ikut terhapus
            User::whereIn('id', $userIds)->delete();               // profil guru ikut terhapus, wali kelas dikosongkan
        });

        $privateFiles->each(fn ($path) => Storage::disk('local')->delete($path));
        $publicFiles->each(fn ($path) => Storage::disk('uploads')->delete($path));

        return $result;
    }
}
