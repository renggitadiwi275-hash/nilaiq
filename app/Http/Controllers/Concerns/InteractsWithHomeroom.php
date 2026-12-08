<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Classroom;
use App\Models\Student;

/**
 * Wali kelas hanya boleh mengakses siswa pada kelas yang menjadi tanggung jawabnya.
 */
trait InteractsWithHomeroom
{
    protected function homeroom(): Classroom
    {
        $teacher = auth()->user()->teacher;
        $classroom = $teacher?->homeroomClassroom;

        abort_unless($classroom, 403, 'Anda belum ditetapkan sebagai wali kelas. Hubungi admin sekolah.');

        return $classroom->loadMissing(['studyProgram', 'academicYear']);
    }

    protected function authorizeStudent(Student $student): Student
    {
        abort_unless($student->classroom_id === $this->homeroom()->id, 403, 'Siswa ini bukan anggota kelas perwalian Anda.');

        return $student;
    }
}
