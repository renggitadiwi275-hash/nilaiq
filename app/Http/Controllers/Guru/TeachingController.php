<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Services\GradeService;
use Illuminate\Http\Request;

class TeachingController extends Controller
{
    use InteractsWithTeacher;

    /** Tujuan halaman pemilih penugasan pada menu sidebar. */
    protected const TARGETS = [
        'grades' => ['route' => 'guru.grades.edit', 'title' => 'Input Nilai', 'desc' => 'Pilih kelas & mapel untuk menginput atau mengubah nilai.', 'icon' => 'clipboard'],
        'components' => ['route' => 'guru.components.index', 'title' => 'Komponen & Bobot', 'desc' => 'Pilih kelas & mapel untuk mengatur komponen penilaian dan bobotnya.', 'icon' => 'sliders'],
    ];

    public function index(Request $request, GradeService $grades)
    {
        $semesters = Semester::with('academicYear')
            ->whereHas('teachingAssignments', fn ($q) => $q->where('teacher_id', $this->teacher()->id))
            ->orderByDesc('start_date')->get();

        $semester = $request->filled('semester')
            ? $semesters->firstWhere('id', (int) $request->query('semester'))
            : Semester::current();

        $cards = $this->myAssignments($semester)->map(function ($ta) use ($grades) {
            $ta->loadCount(['assignments', 'documents']);

            return ['ta' => $ta, 'stats' => GradeService::matrixStats($grades->matrix($ta))];
        });

        return view('guru.teaching.index', compact('cards', 'semesters', 'semester'));
    }

    public function show(TeachingAssignment $teachingAssignment, GradeService $grades)
    {
        $ta = $this->authorizeTeaching($teachingAssignment);
        $matrix = $grades->matrix($ta);

        return view('guru.teaching.show', [
            'ta' => $ta,
            'stats' => GradeService::matrixStats($matrix),
            'matrix' => $matrix,
            'assignments' => $ta->assignments()->withCount('submissions')->latest('due_at')->limit(5)->get(),
            'documents' => $ta->documents()->latest()->limit(5)->get(),
        ]);
    }

    public function choose(string $target)
    {
        abort_unless(isset(self::TARGETS[$target]), 404);

        return view('guru.teaching.choose', [
            'target' => self::TARGETS[$target],
            'tas' => $this->myAssignments(),
        ]);
    }
}
