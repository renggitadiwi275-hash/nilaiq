<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Concerns\InteractsWithHomeroom;
use App\Http\Controllers\Controller;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Services\GradeService;

class DashboardController extends Controller
{
    use InteractsWithHomeroom;

    public function index(GradeService $grades)
    {
        $classroom = $this->homeroom();
        $semester = Semester::current();
        $result = $grades->classResults($classroom, $semester);
        $rows = collect($result['cells'])->flatten(1);
        $finals = $rows->pluck('effective')->filter(fn ($v) => $v !== null);
        $summaries = collect($result['summaries']);

        $stats = [
            'students' => $result['students']->count(),
            'average' => $finals->count() ? round($finals->avg(), 1) : null,
            'pass_rate' => $finals->count() ? round($rows->filter(fn ($r) => $r['passed'] === true)->count() / $finals->count() * 100, 1) : null,
            'need_remedial' => $summaries->filter(fn ($s) => $s['failed'] > 0)->count(),
        ];

        $subjectChart = [
            'labels' => $result['assignments']->map(fn ($ta) => $ta->subject->code)->values()->all(),
            'names' => $result['assignments']->map(fn ($ta) => $ta->subject->name)->values()->all(),
            'values' => $result['assignments']->map(function ($ta) use ($result) {
                $vals = collect($result['cells'])->map(fn ($r) => $r[$ta->id]['effective'] ?? null)->filter(fn ($v) => $v !== null);

                return $vals->count() ? round($vals->avg(), 1) : 0;
            })->values()->all(),
        ];

        $students = $result['students']->keyBy('id');
        $ranking = $summaries->filter(fn ($s) => $s['average'] !== null)->sortByDesc('average')->take(5)
            ->map(fn ($s, $id) => ['student' => $students[$id], 'summary' => $s])->values();
        $attention = $summaries->filter(fn ($s) => $s['failed'] > 0)->sortByDesc('failed')->take(5)
            ->map(fn ($s, $id) => ['student' => $students[$id], 'summary' => $s])->values();

        $reportCounts = $semester
            ? ReportCard::where('semester_id', $semester->id)->where('classroom_id', $classroom->id)
                ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')
            : collect();

        return view('wali.dashboard', [
            'classroom' => $classroom,
            'semester' => $semester,
            'stats' => $stats,
            'subjectChart' => $subjectChart,
            'trend' => GradeService::monthlyTrend($rows, 6),
            'competencies' => GradeService::competencies($rows),
            'ranking' => $ranking,
            'attention' => $attention,
            'reportCounts' => $reportCounts,
        ]);
    }
}
