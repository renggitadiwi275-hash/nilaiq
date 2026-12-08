<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Student;
use App\Services\GradeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports.index', [
            'classrooms' => Classroom::with('studyProgram')->withCount('students')->orderBy('name')->get(),
            'semesters' => Semester::with('academicYear')->orderByDesc('start_date')->get(),
            'current' => Semester::current(),
        ]);
    }

    /** PDF daftar siswa (semua atau per kelas). */
    public function students(Request $request)
    {
        $request->validate(['kelas' => ['nullable', 'exists:classrooms,id'], 'status' => ['nullable', 'in:aktif,lulus,pindah,nonaktif']]);

        $classroom = $request->filled('kelas') ? Classroom::with(['studyProgram', 'homeroomTeacher'])->find($request->query('kelas')) : null;

        $students = Student::with('classroom')
            ->when($classroom, fn ($q) => $q->where('classroom_id', $classroom->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('classroom_id')->orderBy('name')
            ->get();

        $pdf = Pdf::loadView('pdf.students', compact('students', 'classroom'))->setPaper('a4', 'portrait');

        return request()->boolean('preview') ? $pdf->stream('daftar-siswa-'.Str::slug($classroom?->name ?? 'semua-kelas').'.pdf') : $pdf->download('daftar-siswa-'.Str::slug($classroom?->name ?? 'semua-kelas').'.pdf');
    }

    /** PDF rekap nilai akhir & ketuntasan satu kelas. */
    public function classroom(Request $request, GradeService $grades)
    {
        $data = $request->validate([
            'kelas' => ['required', 'exists:classrooms,id'],
            'semester' => ['required', 'exists:semesters,id'],
        ]);

        $classroom = Classroom::with(['studyProgram', 'homeroomTeacher'])->findOrFail($data['kelas']);
        $semester = Semester::with('academicYear')->findOrFail($data['semester']);
        $result = $grades->classResults($classroom, $semester);

        $pdf = Pdf::loadView('pdf.class-recap', compact('classroom', 'semester', 'result'))->setPaper('a4', 'landscape');

        return request()->boolean('preview') ? $pdf->stream('rekap-nilai-'.Str::slug($classroom->name).'-'.Str::slug($semester->label).'.pdf') : $pdf->download('rekap-nilai-'.Str::slug($classroom->name).'-'.Str::slug($semester->label).'.pdf');
    }
}
