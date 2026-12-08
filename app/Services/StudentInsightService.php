<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * Menyusun data dashboard siswa dari data asli di database:
 * statistik, capaian kompetensi, tren nilai, tugas, target bulanan, dan badge.
 */
class StudentInsightService
{
    public function __construct(protected GradeService $grades)
    {
    }

    public function build(Student $student, ?Semester $semester = null): array
    {
        $semester ??= Semester::current();
        $rows = $this->grades->studentResults($student, $semester);
        $summary = GradeService::summarize($rows);
        $competencies = GradeService::competencies($rows);
        $trend = GradeService::monthlyTrend($rows, 6);
        $tasks = $this->tasks($student, $semester);
        $badges = AchievementService::evaluate($rows, $summary, $competencies, $tasks);

        return [
            'semester' => $semester,
            'rows' => $rows,
            'summary' => $summary,
            'competencies' => $competencies,
            'trend' => $trend,
            'tasks' => $tasks,
            'badges' => $badges,
            'earnedBadges' => array_values(array_filter($badges, fn ($b) => $b['earned'])),
        ];
    }

    /** Statistik tugas: progres semester, tugas mendatang, target bulan ini. */
    public function tasks(Student $student, ?Semester $semester): array
    {
        $assignments = $this->assignmentsFor($student, $semester);
        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()->keyBy('assignment_id');

        $total = $assignments->count();
        $done = $assignments->filter(fn ($a) => $submissions->has($a->id))->count();

        $upcoming = $assignments
            ->filter(fn ($a) => $a->due_at->isFuture() && ! $submissions->has($a->id))
            ->sortBy('due_at')->values();

        $overdue = $assignments
            ->filter(fn ($a) => $a->due_at->isPast() && ! $submissions->has($a->id))
            ->count();

        $onTime = $submissions->filter(function ($s) use ($assignments) {
            $a = $assignments->firstWhere('id', $s->assignment_id);

            return $a && $s->submitted_at && $s->submitted_at->lte($a->due_at);
        })->count();

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $monthItems = $assignments->filter(fn ($a) => $a->due_at->between($monthStart, $monthEnd));
        $monthDone = $monthItems->filter(fn ($a) => $submissions->has($a->id))->count();
        $monthTotal = $monthItems->count();

        return [
            'total' => $total,
            'done' => $done,
            'progress' => $total ? (int) round($done / $total * 100) : 0,
            'upcoming' => $upcoming,
            'overdue' => $overdue,
            'on_time' => $onTime,
            'graded' => $submissions->whereNotNull('score')->count(),
            'month_total' => $monthTotal,
            'month_done' => $monthDone,
            'month_remaining' => max($monthTotal - $monthDone, 0),
            'month_progress' => $monthTotal ? (int) round($monthDone / $monthTotal * 100) : 100,
        ];
    }

    public function assignmentsFor(Student $student, ?Semester $semester): Collection
    {
        if (! $student->classroom_id) {
            return collect();
        }

        return Assignment::with(['teachingAssignment.subject'])
            ->whereHas('teachingAssignment', function ($q) use ($student, $semester) {
                $q->where('classroom_id', $student->classroom_id);
                if ($semester) {
                    $q->where('semester_id', $semester->id);
                }
            })
            ->orderBy('due_at')
            ->get();
    }
}
