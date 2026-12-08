<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Concerns\InteractsWithHomeroom;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentNote;
use App\Services\GradeService;
use App\Services\StudentInsightService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use InteractsWithHomeroom;

    public function index(Request $request, GradeService $grades)
    {
        $classroom = $this->homeroom();
        $result = $grades->classResults($classroom);

        $students = Student::with('user')
            ->where('classroom_id', $classroom->id)
            ->search($request->query('q'))
            ->when($request->filled('jk'), fn ($q) => $q->where('gender', $request->query('jk')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('wali.students.index', [
            'classroom' => $classroom,
            'students' => $students,
            'summaries' => $result['summaries'],
        ]);
    }

    public function show(Student $student, StudentInsightService $insights)
    {
        $this->authorizeStudent($student);
        $student->load(['user', 'classroom']);
        $data = $insights->build($student);
        $semester = Semester::current();

        return view('wali.students.show', $data + [
            'student' => $student,
            'classroom' => $this->homeroom(),
            'notes' => StudentNote::with('author')->where('student_id', $student->id)
                ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
                ->latest('noted_on')->get(),
        ]);
    }
}
