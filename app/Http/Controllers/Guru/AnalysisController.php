<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\TeachingAssignment;
use App\Services\GradeService;

class AnalysisController extends Controller
{
    use InteractsWithTeacher;

    public function index(GradeService $grades)
    {
        $items = $this->myAssignments()->map(function ($ta) use ($grades) {
            return ['ta' => $ta, 'stats' => GradeService::matrixStats($grades->matrix($ta))];
        });

        $chart = [
            'labels' => $items->map(fn ($i) => $i['ta']->subject->code.' '.$i['ta']->classroom->name)->values()->all(),
            'average' => $items->map(fn ($i) => $i['stats']['average'] ?? 0)->values()->all(),
            'pass' => $items->map(fn ($i) => $i['stats']['pass_rate'] ?? 0)->values()->all(),
        ];

        return view('guru.analysis.index', compact('items', 'chart'));
    }

    public function show(TeachingAssignment $teachingAssignment, GradeService $grades)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);
        $matrix = $grades->matrix($ta);
        $stats = GradeService::matrixStats($matrix);
        $graded = $matrix->filter(fn ($r) => $r['effective'] !== null)->sortByDesc('effective')->values();

        $componentAverages = $ta->components->map(function ($c) use ($matrix) {
            $scores = $matrix->map(fn ($r) => $r['scores'][$c->id] ?? null)->filter(fn ($v) => $v !== null);

            return ['name' => $c->name, 'aspect' => $c->aspect, 'weight' => $c->weight, 'average' => $scores->count() ? round($scores->avg(), 1) : null, 'count' => $scores->count()];
        });

        return view('guru.analysis.show', [
            'ta' => $ta,
            'matrix' => $matrix,
            'stats' => $stats,
            'distribution' => GradeService::distribution($matrix->pluck('effective')),
            'componentAverages' => $componentAverages,
            'competencies' => GradeService::competencies($matrix),
            'trend' => GradeService::monthlyTrend($matrix),
            'top' => $graded->take(5),
            'bottom' => $graded->reverse()->take(5)->values(),
        ]);
    }
}
