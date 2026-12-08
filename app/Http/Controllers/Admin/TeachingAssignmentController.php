<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeachingAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $semesterId = $request->query('semester', Semester::current()?->id);
        $term = $request->query('q');

        $assignments = TeachingAssignment::query()
            ->select('teaching_assignments.*')
            ->with(['teacher', 'subject', 'classroom', 'semester.academicYear'])
            ->withCount('components')
            ->when($semesterId, fn ($q) => $q->where('teaching_assignments.semester_id', $semesterId))
            ->when($request->filled('guru'), fn ($q) => $q->where('teaching_assignments.teacher_id', $request->query('guru')))
            ->when($request->filled('kelas'), fn ($q) => $q->where('teaching_assignments.classroom_id', $request->query('kelas')))
            ->when($term, fn ($q) => $q->whereHas('subject', fn ($s) => $s->where('name', 'like', "%{$term}%")))
            ->join('classrooms', 'classrooms.id', '=', 'teaching_assignments.classroom_id')
            ->orderBy('classrooms.name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.teaching.index', [
            'assignments' => $assignments,
            'semesterId' => $semesterId,
            'semesters' => Semester::with('academicYear')->orderByDesc('start_date')->get(),
            'teachers' => Teacher::orderBy('name')->get(),
            'classrooms' => Classroom::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.teaching.form', $this->formData(new TeachingAssignment(['semester_id' => Semester::current()?->id])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $ta = TeachingAssignment::create($data);
            $ta->applyDefaultComponents(); // template bawaan (dapat diubah guru)
        });

        return redirect()->route('admin.penugasan.index')->with('celebrate', 'Penugasan mengajar berhasil dibuat dengan komponen nilai bawaan.');
    }

    public function edit(TeachingAssignment $teachingAssignment)
    {
        return view('admin.teaching.form', $this->formData($teachingAssignment));
    }

    public function update(Request $request, TeachingAssignment $teachingAssignment)
    {
        $teachingAssignment->update($this->validated($request, $teachingAssignment));

        return redirect()->route('admin.penugasan.index')->with('success', 'Penugasan mengajar berhasil diperbarui.');
    }

    public function destroy(TeachingAssignment $teachingAssignment)
    {
        $teachingAssignment->delete();

        return back()->with('success', 'Penugasan beserta komponen dan nilainya telah dihapus.');
    }

    protected function formData(TeachingAssignment $ta): array
    {
        return [
            'ta' => $ta,
            'teachers' => Teacher::orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'classrooms' => Classroom::orderBy('name')->get(),
            'semesters' => Semester::with('academicYear')->orderByDesc('start_date')->get(),
        ];
    }

    protected function validated(Request $request, ?TeachingAssignment $ta = null): array
    {
        return $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'subject_id' => ['required', 'exists:subjects,id',
                Rule::unique('teaching_assignments', 'subject_id')
                    ->where('classroom_id', $request->input('classroom_id'))
                    ->where('semester_id', $request->input('semester_id'))
                    ->ignore($ta?->id)],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
        ], [
            'subject_id.unique' => 'Mapel ini sudah memiliki guru di kelas dan semester yang sama.',
        ], ['teacher_id' => 'guru', 'subject_id' => 'mata pelajaran', 'classroom_id' => 'kelas', 'semester_id' => 'semester']);
    }
}
