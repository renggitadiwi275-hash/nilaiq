<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Guru hanya boleh mengelola kelas & mapel sesuai penugasannya.
 */
trait InteractsWithTeacher
{
    protected function teacher(): Teacher
    {
        $teacher = auth()->user()->teacher;
        abort_unless($teacher, 403, 'Akun ini belum terhubung dengan data guru.');

        return $teacher;
    }

    /** Pastikan penugasan mengajar milik guru yang sedang login. */
    protected function authorizeTeaching(TeachingAssignment $ta): TeachingAssignment
    {
        abort_unless($ta->teacher_id === $this->teacher()->id, 403, 'Penugasan ini bukan milik Anda.');

        return $ta->loadMissing(['subject', 'classroom.studyProgram', 'semester.academicYear', 'components']);
    }

    protected function teachingQuery(?int $semesterId = null): Builder
    {
        return TeachingAssignment::query()
            ->where('teacher_id', $this->teacher()->id)
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId));
    }

    /** Penugasan milik guru pada semester tertentu (default: semester aktif). */
    protected function myAssignments(?Semester $semester = null): Collection
    {
        $semester ??= Semester::current();

        return $this->teachingQuery($semester?->id)
            ->with(['subject', 'classroom', 'components', 'semester.academicYear'])
            ->get()
            ->sortBy(fn ($t) => $t->classroom->name.$t->subject->name)
            ->values();
    }
}
