<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\TeacherApplication;
use App\Services\TeacherApplicationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Guru mengajukan mapel/kelas tambahan yang diajar (peran tidak dapat diubah sendiri).
 * Pengajuan baru berlaku setelah disetujui admin.
 */
class ApplicationController extends Controller
{
    use InteractsWithTeacher;

    public function index()
    {
        $teacher = $this->teacher()->load('homeroomClassroom');
        $year = AcademicYear::current();

        return view('guru.applications.index', [
            'teacher' => $teacher,
            'applications' => TeacherApplication::with(['subject', 'classroom', 'reviewer'])
                ->where('teacher_id', $teacher->id)->latest()->paginate(10),
            'subjects' => Subject::with('studyProgram')->orderBy('group')->orderBy('name')->get(),
            'classrooms' => Classroom::with('studyProgram')
                ->when($year, fn ($q) => $q->where('academic_year_id', $year->id))
                ->orderBy('grade_level')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, TeacherApplicationService $service)
    {
        $teacher = $this->teacher();
        $year = AcademicYear::current();
        $classroomIds = Classroom::when($year, fn ($q) => $q->where('academic_year_id', $year->id))->pluck('id')->all();

        $data = $request->validate([
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*' => ['integer', 'exists:subjects,id'],
            'classrooms' => ['required', 'array', 'min:1'],
            'classrooms.*' => ['integer', Rule::in($classroomIds)],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'subjects.required' => 'Pilih minimal satu mata pelajaran.',
            'classrooms.required' => 'Pilih kelas untuk mata pelajaran yang diajukan.',
        ], ['subjects' => 'mata pelajaran', 'classrooms' => 'kelas']);

        // Peran (guru / wali kelas) dipilih saat mendaftar dan tidak dapat diubah sendiri.
        $created = $service->submit($teacher, $data['subjects'], $data['classrooms'], null, $data['note'] ?? null);

        return back()->with(
            $created->isNotEmpty() ? 'success' : 'info',
            $created->isNotEmpty()
                ? $created->count().' pengajuan terkirim dan menunggu persetujuan admin.'
                : 'Tidak ada pengajuan baru: pilihan tersebut sudah diajukan/diajar, atau mapel kejuruan tidak sesuai program kelas.'
        );
    }

    public function destroy(TeacherApplication $application)
    {
        abort_unless($application->teacher_id === $this->teacher()->id, 403);

        if ($application->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.');
        }

        $application->delete();

        return back()->with('success', 'Pengajuan dibatalkan.');
    }
}
