<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\GradeService;

class DashboardController extends Controller
{
    public function index(GradeService $grades)
    {
        $semester = Semester::current();

        $stats = [
            'students' => Student::where('status', 'aktif')->count(),
            'teachers' => Teacher::whereHas('user', fn ($u) => $u->where('approval_status', 'approved'))->count(),
            'classrooms' => Classroom::count(),
            'subjects' => Subject::count(),
            'pending' => Teacher::where(fn ($q) => $q->whereHas('user', fn ($u) => $u->where('approval_status', 'pending'))
                ->orWhereHas('applications', fn ($a) => $a->where('status', 'pending')))->count(),
            'active_accounts' => User::where('is_active', true)->where('approval_status', 'approved')->count(),
        ];

        $programs = StudyProgram::withCount(['classrooms'])
            ->get()
            ->map(function ($p) {
                $p->students_total = Student::where('status', 'aktif')
                    ->whereHas('classroom', fn ($q) => $q->where('study_program_id', $p->id))->count();

                return $p;
            });

        // Ketuntasan & distribusi nilai seluruh sekolah dari data nilai sebenarnya.
        $finals = collect();
        $classSummaries = collect();
        $trendRows = collect();
        $results = [];
        foreach (Classroom::with('studyProgram')->orderBy('name')->get() as $classroom) {
            $result = $grades->classResults($classroom, $semester);
            $results[] = [$classroom, $result];
            $rows = collect($result['cells'])->flatten(1);
            $trendRows = $trendRows->merge($rows);
            $classFinals = $rows->pluck('effective')->filter(fn ($v) => $v !== null);
            $finals = $finals->merge($classFinals);
            $classSummaries->push([
                'classroom' => $classroom,
                'average' => $classFinals->count() ? round($classFinals->avg(), 1) : null,
                'pass_rate' => $classFinals->count()
                    ? round($rows->filter(fn ($r) => $r['passed'] === true)->count() / $classFinals->count() * 100, 1)
                    : null,
                'students' => $result['students']->count(),
            ]);
        }

        $passed = $trendRows->filter(fn ($r) => $r['passed'] === true)->count();
        $graded = $finals->count();

        $overview = [
            'average' => $graded ? round($finals->avg(), 1) : null,
            'pass_rate' => $graded ? round($passed / $graded * 100, 1) : null,
            'passed' => $passed,
            'failed' => $graded - $passed,
            'teaching' => $semester ? TeachingAssignment::where('semester_id', $semester->id)->count() : 0,
        ];

        // Analisis berbasis aturan: mapel dengan ketuntasan terendah & siswa yang perlu perhatian
        // (≥ 2 mapel di bawah KKM). Dihitung dari nilai akhir efektif yang tersimpan.
        $subjectPass = $trendRows->filter(fn ($r) => $r['passed'] !== null)
            ->groupBy(fn ($r) => $r['subject']->name)
            ->map(fn ($rows, $name) => [
                'name' => $name,
                'rate' => round($rows->where('passed', true)->count() / $rows->count() * 100, 1),
                'count' => $rows->count(),
            ])
            ->sortBy('rate')->take(5)->values();

        $attention = collect();
        foreach ($results as [$classroom, $result]) {
            foreach ($result['students'] as $student) {
                $failed = $result['summaries'][$student->id]['failed'] ?? 0;
                if ($failed >= 2) {
                    $attention->push(['student' => $student, 'classroom' => $classroom, 'failed' => $failed,
                        'average' => $result['summaries'][$student->id]['average'] ?? null]);
                }
            }
        }
        $attention = $attention->sortByDesc('failed')->take(5)->values();

        $pendingTeachers = Teacher::with('user')
            ->withExists(['applications as asks_homeroom' => fn ($q) => $q->where('type', 'wali_kelas')])
            ->whereHas('user', fn ($u) => $u->where('approval_status', 'pending'))
            ->latest()->limit(4)->get();
        $activities = app(\App\Services\ActivityFeedService::class)->latest(7);

        $distribution = GradeService::distribution($finals);
        $trend = GradeService::monthlyTrend($trendRows, 6);
        $recentUsers = User::whereNotNull('last_login_at')->latest('last_login_at')->limit(5)->get();

        return view('admin.dashboard', compact(
            'semester', 'stats', 'programs', 'overview', 'distribution', 'trend', 'classSummaries', 'recentUsers',
            'subjectPass', 'attention', 'pendingTeachers', 'activities'
        ));
    }
}
