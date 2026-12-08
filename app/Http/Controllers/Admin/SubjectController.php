<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudyProgram;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->query('q');

        $subjects = Subject::with('studyProgram')
            ->withCount('teachingAssignments')
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->when($request->filled('kelompok'), fn ($q) => $q->where('group', $request->query('kelompok')))
            ->when($request->filled('program'), fn ($q) => $q->where('study_program_id', $request->query('program')))
            ->orderBy('group')->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.subjects.index', [
            'subjects' => $subjects,
            'programs' => StudyProgram::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.subjects.form', [
            'subject' => new Subject(['group' => 'umum', 'kkm' => (float) setting('default_kkm', 75), 'icon' => 'book']),
            'programs' => StudyProgram::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $subject = Subject::create($this->validated($request));

        return redirect()->route('admin.mapel.index')->with('celebrate', 'Mata pelajaran '.$subject->name.' berhasil ditambahkan.');
    }

    public function edit(Subject $subject)
    {
        return view('admin.subjects.form', [
            'subject' => $subject,
            'programs' => StudyProgram::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Subject $subject)
    {
        $subject->update($this->validated($request, $subject));

        return redirect()->route('admin.mapel.index')->with('success', 'Mata pelajaran '.$subject->name.' berhasil diperbarui.');
    }

    public function destroy(Subject $subject)
    {
        if ($subject->teachingAssignments()->exists()) {
            return back()->with('error', 'Mata pelajaran masih dipakai pada penugasan guru.');
        }

        $subject->delete();

        return back()->with('success', 'Mata pelajaran telah dihapus.');
    }

    protected function validated(Request $request, ?Subject $subject = null): array
    {
        return $request->validate([
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('subjects', 'code')->ignore($subject?->id)],
            'name' => ['required', 'string', 'max:120'],
            'group' => ['required', Rule::in(array_keys(Subject::GROUPS))],
            'study_program_id' => ['nullable', 'required_if:group,kejuruan', 'exists:study_programs,id'],
            'kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'icon' => ['required', Rule::in(array_keys(Subject::ICONS))],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'study_program_id.required_if' => 'Mapel kejuruan wajib memiliki program keahlian.',
        ], [
            'code' => 'kode', 'name' => 'nama mapel', 'group' => 'kelompok', 'study_program_id' => 'program keahlian',
            'kkm' => 'KKM', 'icon' => 'ikon', 'description' => 'deskripsi',
        ]);
    }
}
