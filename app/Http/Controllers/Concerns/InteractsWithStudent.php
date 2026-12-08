<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Student;

/**
 * Siswa hanya boleh mengakses data miliknya sendiri.
 */
trait InteractsWithStudent
{
    protected function student(): Student
    {
        $student = auth()->user()->student;
        abort_unless($student, 403, 'Akun ini belum terhubung dengan data siswa.');

        return $student->loadMissing(['classroom.studyProgram', 'classroom.homeroomTeacher']);
    }
}
