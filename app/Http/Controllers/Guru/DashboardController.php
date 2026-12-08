<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Semester;
use App\Services\GradeService;

class DashboardController extends Controller
{
    use InteractsWithTeacher;

    public function index(GradeService $grades)
    {
        $teacher = $this->teacher();
        $semester = Semester::current();
        $tas = $this->myAssignments($semester);

        $cards = $tas->map(function ($ta) use ($grades) {
            $matrix = $grades->matrix($ta);

            return ['ta' => $ta, 'matrix' => $matrix, 'stats' => GradeService::matrixStats($matrix)];
        });

        $rows = $cards->flatMap(fn ($c) => $c['matrix']);
        $finals = $rows->pluck('effective')->filter(fn ($v) => $v !== null);
        $passed = $rows->filter(fn ($r) => $r['passed'] === true)->count();

        $stats = [
            'classes' => $tas->pluck('classroom_id')->unique()->count(),
            'subjects' => $tas->count(),
            'students' => $rows->pluck('student.id')->unique()->count(),
            'average' => $finals->count() ? round($finals->avg(), 1) : null,
            'pass_rate' => $finals->count() ? round($passed / $finals->count() * 100, 1) : null,
            'remedial' => $rows->filter(fn ($r) => $r['passed'] === false)->count(),
        ];

        $taIds = $tas->pluck('id');
        $pendingQuery = AssignmentSubmission::whereNull('score')
            ->whereHas('assignment', fn ($q) => $q->whereIn('teaching_assignment_id', $taIds));
        $pendingCount = (clone $pendingQuery)->count();
        $pending = $pendingQuery->with(['assignment.teachingAssignment.subject', 'assignment.teachingAssignment.classroom', 'student'])
            ->latest('submitted_at')->limit(5)->get();

        $upcoming = Assignment::with(['teachingAssignment.subject', 'teachingAssignment.classroom'])
            ->withCount('submissions')
            ->whereIn('teaching_assignment_id', $taIds)
            ->where('due_at', '>=', now())
            ->orderBy('due_at')->limit(4)->get();

        return view('guru.dashboard', [
            'teacher' => $teacher,
            'semester' => $semester,
            'cards' => $cards,
            'stats' => $stats,
            'distribution' => GradeService::distribution($finals),
            'trend' => GradeService::monthlyTrend($rows, 6),
            'competencies' => GradeService::competencies($rows),
            'pending' => $pending,
            'pendingCount' => $pendingCount,
            'upcoming' => $upcoming,
        ]);
    }
}
