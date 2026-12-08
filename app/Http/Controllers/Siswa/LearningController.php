<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Concerns\InteractsWithStudent;
use App\Http\Controllers\Controller;
use App\Models\Remedial;
use App\Models\Semester;
use App\Services\GradeService;
use App\Services\ReportCardService;
use App\Services\StudentInsightService;
use Illuminate\Http\Request;

/**
 * Halaman siswa: Nilai Saya, Progress Belajar, Evaluasi & Remedial, Rapor, Pencapaian.
 */
class LearningController extends Controller
{
    use InteractsWithStudent;

    public function grades(Request $request, GradeService $grades)
    {
        $student = $this->student();
        $semesters = Semester::with('academicYear')
            ->whereHas('teachingAssignments', fn ($q) => $q->where('classroom_id', $student->classroom_id))
            ->orderByDesc('start_date')->get();

        $semester = $request->filled('semester')
            ? ($semesters->firstWhere('id', (int) $request->query('semester')) ?? Semester::current())
            : Semester::current();

        $rows = $grades->studentResults($student, $semester);

        $term = mb_strtolower((string) $request->query('q'));
        $filtered = $rows->filter(function ($r) use ($term, $request) {
            if ($term !== '' && ! str_contains(mb_strtolower($r['subject']->name), $term)) {
                return false;
            }

            return match ($request->query('status')) {
                'tuntas' => $r['passed'] === true,
                'remedial' => $r['passed'] === false,
                'belum' => $r['passed'] === null,
                default => true,
            };
        });

        return view('siswa.grades', [
            'student' => $student,
            'semesters' => $semesters,
            'semester' => $semester,
            'rows' => $filtered,
            'summary' => GradeService::summarize($rows),
        ]);
    }

    public function progress(StudentInsightService $insights)
    {
        $student = $this->student();

        return view('siswa.progress', $insights->build($student) + ['student' => $student]);
    }

    public function evaluation(GradeService $grades)
    {
        $student = $this->student();
        $rows = $grades->studentResults($student);
        $remedials = Remedial::with(['teachingAssignment.subject', 'teachingAssignment.teacher'])
            ->where('student_id', $student->id)
            ->latest('scheduled_at')
            ->get();

        return view('siswa.evaluation', [
            'student' => $student,
            'rows' => $rows,
            'summary' => GradeService::summarize($rows),
            'below' => $rows->filter(fn ($r) => $r['passed'] === false),
            'remedials' => $remedials,
            'predicates' => $rows->groupBy('predicate')->map->count(),
        ]);
    }

    public function reportCard(ReportCardService $service)
    {
        $student = $this->student();
        $data = $service->build($student);

        return view('siswa.report-card', $data);
    }

    public function reportCardPdf(ReportCardService $service)
    {
        $student = $this->student();
        $data = $service->build($student);
        abort_unless($data['card']->exists && $data['card']->status === 'divalidasi', 403, 'Rapor belum divalidasi wali kelas.');

        return $service->download($student);
    }

    public function achievements(StudentInsightService $insights)
    {
        $student = $this->student();

        return view('siswa.achievements', $insights->build($student) + ['student' => $student]);
    }
}
