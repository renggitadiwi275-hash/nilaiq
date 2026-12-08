<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\TeachingAssignment;
use App\Services\GradeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class RecapController extends Controller
{
    use InteractsWithTeacher;

    public function index(GradeService $grades)
    {
        $items = $this->myAssignments()->map(fn ($ta) => [
            'ta' => $ta,
            'stats' => GradeService::matrixStats($grades->matrix($ta)),
        ]);

        return view('guru.recap.index', compact('items'));
    }

    public function show(TeachingAssignment $teachingAssignment, GradeService $grades)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);
        $matrix = $grades->matrix($ta);

        return view('guru.recap.show', [
            'ta' => $ta,
            'matrix' => $matrix,
            'stats' => GradeService::matrixStats($matrix),
        ]);
    }

    public function pdf(TeachingAssignment $teachingAssignment, GradeService $grades)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);
        $ta->loadMissing('teacher');
        $matrix = $grades->matrix($ta);
        $stats = GradeService::matrixStats($matrix);

        $pdf = Pdf::loadView('pdf.recap', compact('ta', 'matrix', 'stats'))
            ->setPaper('a4', $ta->components->count() > 5 ? 'landscape' : 'portrait');

        return request()->boolean('preview') ? $pdf->stream('rekap-nilai-'.Str::slug($ta->subject->name.'-'.$ta->classroom->name).'.pdf') : $pdf->download('rekap-nilai-'.Str::slug($ta->subject->name.'-'.$ta->classroom->name).'.pdf');
    }
}
