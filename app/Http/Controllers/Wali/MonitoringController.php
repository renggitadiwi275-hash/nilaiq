<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Concerns\InteractsWithHomeroom;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Services\GradeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MonitoringController extends Controller
{
    use InteractsWithHomeroom;

    /** Matriks nilai akhir siswa × mapel + tren perkembangan kelas. */
    public function monitoring(Request $request, GradeService $grades)
    {
        $classroom = $this->homeroom();
        $result = $grades->classResults($classroom);
        $rows = collect($result['cells'])->flatten(1);

        $term = mb_strtolower((string) $request->query('q'));
        $students = $result['students']->filter(fn ($s) => $term === '' || str_contains(mb_strtolower($s->name), $term));

        return view('wali.monitoring', [
            'classroom' => $classroom,
            'result' => $result,
            'students' => $students,
            'trend' => GradeService::monthlyTrend($rows, 6),
            'semester' => Semester::current(),
        ]);
    }

    /** Analisis ketuntasan per mapel dan per siswa. */
    public function completeness(Request $request, GradeService $grades)
    {
        $classroom = $this->homeroom();
        $result = $grades->classResults($classroom);

        $subjects = $result['assignments']->map(function ($ta) use ($result) {
            $cells = collect($result['cells'])->map(fn ($r) => $r[$ta->id]);
            $graded = $cells->filter(fn ($c) => $c['effective'] !== null);
            $passed = $graded->filter(fn ($c) => $c['passed'])->count();

            return [
                'ta' => $ta,
                'graded' => $graded->count(),
                'passed' => $passed,
                'failed' => $graded->count() - $passed,
                'rate' => $graded->count() ? round($passed / $graded->count() * 100, 1) : null,
                'average' => $graded->count() ? round($graded->avg('effective'), 1) : null,
            ];
        });

        $filter = $request->query('status');
        $students = $result['students']->filter(function ($s) use ($result, $filter) {
            $sum = $result['summaries'][$s->id];

            return match ($filter) {
                'tuntas' => $sum['failed'] === 0 && $sum['complete'] > 0,
                'remedial' => $sum['failed'] > 0,
                default => true,
            };
        });

        $all = collect($result['summaries']);

        return view('wali.completeness', [
            'classroom' => $classroom,
            'result' => $result,
            'subjects' => $subjects,
            'students' => $students,
            'overall' => [
                'tuntas' => $all->filter(fn ($s) => $s['failed'] === 0 && $s['complete'] > 0)->count(),
                'remedial' => $all->filter(fn ($s) => $s['failed'] > 0)->count(),
                'belum' => $all->filter(fn ($s) => $s['complete'] === 0)->count(),
            ],
        ]);
    }

    public function pdf(GradeService $grades)
    {
        $classroom = $this->homeroom();
        $classroom->loadMissing('homeroomTeacher');
        $semester = Semester::current();
        abort_unless($semester, 404);
        $result = $grades->classResults($classroom, $semester);

        $pdf = Pdf::loadView('pdf.class-recap', compact('classroom', 'semester', 'result'))->setPaper('a4', 'landscape');

        return request()->boolean('preview') ? $pdf->stream('rekap-hasil-belajar-'.Str::slug($classroom->name).'.pdf') : $pdf->download('rekap-hasil-belajar-'.Str::slug($classroom->name).'.pdf');
    }
}
