<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::with(['classroom.studyProgram', 'user'])
            ->search($request->query('q'))
            ->when($request->filled('kelas'), fn ($q) => $q->where('classroom_id', $request->query('kelas')))
            ->when($request->filled('program'), fn ($q) => $q->whereHas(
                'classroom', fn ($c) => $c->where('study_program_id', $request->query('program'))
            ))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('jk'), fn ($q) => $q->where('gender', $request->query('jk')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'classrooms' => Classroom::orderBy('name')->get(),
            'programs' => StudyProgram::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.students.form', [
            'student' => new Student(['status' => 'aktif', 'gender' => 'P']),
            'classrooms' => Classroom::with('studyProgram')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        // Kata sandi awal selalu sementara: dibuat acak bila dikosongkan, dan wajib diganti saat login pertama.
        $temporary = $data['password'] ?: AdminAccountService::temporaryPassword();

        DB::transaction(function () use ($request, $data, $temporary) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'] ?: $data['nis'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make($temporary),
                'role' => 'siswa',
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $student = new Student(collect($data)->except(['username', 'email', 'password', 'photo'])->all());
            $student->user_id = $user->id;
            if ($request->hasFile('photo')) {
                $student->photo_path = $this->storePublicFile($request->file('photo'), 'students');
            }
            $student->save();
        });

        $note = $data['password'] ? '' : ' Kata sandi sementara: '.$temporary.' (wajib diganti saat login pertama).';

        return redirect()->route('admin.siswa.index')->with('celebrate', 'Data siswa '.$data['name'].' berhasil ditambahkan.'.$note);
    }

    public function edit(Student $student)
    {
        return view('admin.students.form', [
            'student' => $student->load('user'),
            'classrooms' => Classroom::with('studyProgram')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Student $student)
    {
        $data = $this->validated($request, $student);

        DB::transaction(function () use ($request, $data, $student) {
            $student->fill(collect($data)->except(['username', 'email', 'password', 'photo'])->all());

            if ($request->hasFile('photo')) {
                $this->deletePublicFile($student->photo_path);
                $student->photo_path = $this->storePublicFile($request->file('photo'), 'students');
            } elseif ($request->boolean('remove_photo')) {
                $this->deletePublicFile($student->photo_path);
                $student->photo_path = null;
            }
            $student->save();

            if ($student->user) {
                $student->user->fill([
                    'name' => $data['name'],
                    'username' => $data['username'] ?: ($data['nis'] ?: $student->user->username),
                    'email' => $data['email'] ?? null,
                ]);
                if (! empty($data['password'])) {
                    $student->user->password = Hash::make($data['password']);
                    $student->user->must_change_password = true;
                }
                $student->user->save();
            }
        });

        return redirect()->route('admin.siswa.index')->with('success', 'Data siswa '.$student->name.' berhasil diperbarui.');
    }

    public function destroy(Student $student)
    {
        DB::transaction(function () use ($student) {
            $this->deletePublicFile($student->photo_path);
            $user = $student->user;
            $student->delete();
            $user?->delete();
        });

        return back()->with('success', 'Data siswa '.$student->name.' telah dihapus.');
    }

    protected function validated(Request $request, ?Student $student = null): array
    {
        $userId = $student?->user_id;

        return $request->validate([
            'nis' => ['nullable', 'string', 'max:20', Rule::unique('students', 'nis')->ignore($student?->id)],
            'nisn' => ['nullable', 'digits_between:8,20', Rule::unique('students', 'nisn')->ignore($student?->id)],
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['nullable', 'in:L,P'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:500'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(array_keys(Student::STATUSES))],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'username' => [$student?->user ? 'nullable' : 'required_without:nis', 'nullable', 'alpha_dash', 'max:60', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'username.required_without' => 'Isi username bila NIS dikosongkan.',
        ], [
            'nis' => 'NIS', 'nisn' => 'NISN', 'name' => 'nama', 'gender' => 'jenis kelamin', 'classroom_id' => 'kelas',
            'birth_place' => 'tempat lahir', 'birth_date' => 'tanggal lahir', 'parent_name' => 'nama orang tua',
            'parent_phone' => 'HP orang tua', 'photo' => 'foto', 'password' => 'kata sandi',
        ]);
    }
}
