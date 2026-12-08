<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudyProgram;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudyProgramController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->query('q');

        $programs = StudyProgram::withCount(['classrooms', 'subjects'])
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return view('admin.study-programs.index', compact('programs'));
    }

    public function create()
    {
        return view('admin.study-programs.form', ['program' => new StudyProgram()]);
    }

    public function store(Request $request)
    {
        $program = StudyProgram::create($this->validated($request));

        return redirect()->route('admin.program-keahlian.index')->with('celebrate', 'Program keahlian '.$program->name.' berhasil ditambahkan.');
    }

    public function edit(StudyProgram $studyProgram)
    {
        return view('admin.study-programs.form', ['program' => $studyProgram]);
    }

    public function update(Request $request, StudyProgram $studyProgram)
    {
        $studyProgram->update($this->validated($request, $studyProgram));

        return redirect()->route('admin.program-keahlian.index')->with('success', 'Program keahlian berhasil diperbarui.');
    }

    public function destroy(StudyProgram $studyProgram)
    {
        if ($studyProgram->classrooms()->exists()) {
            return back()->with('error', 'Program keahlian masih dipakai oleh data kelas.');
        }

        $studyProgram->delete();

        return back()->with('success', 'Program keahlian telah dihapus.');
    }

    protected function validated(Request $request, ?StudyProgram $program = null): array
    {
        return $request->validate([
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('study_programs', 'code')->ignore($program?->id)],
            'name' => ['required', 'string', 'max:150'],
            'head_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [], ['code' => 'kode', 'name' => 'nama program', 'head_name' => 'ketua program', 'description' => 'deskripsi']);
    }
}
