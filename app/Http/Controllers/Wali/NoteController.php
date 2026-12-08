<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Concerns\InteractsWithHomeroom;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\StudentNote;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    use InteractsWithHomeroom;

    public function index(Request $request)
    {
        $classroom = $this->homeroom();
        $students = $classroom->students()->where('status', 'aktif')->orderBy('name')->get();
        $term = $request->query('q');

        $notes = StudentNote::with(['student', 'author'])
            ->whereIn('student_id', $students->pluck('id'))
            ->when($request->filled('siswa'), fn ($q) => $q->where('student_id', $request->query('siswa')))
            ->when($request->filled('kategori'), fn ($q) => $q->where('category', $request->query('kategori')))
            ->when($term, fn ($q) => $q->where('note', 'like', "%{$term}%"))
            ->latest('noted_on')->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('wali.notes.index', compact('classroom', 'students', 'notes'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        StudentNote::create($data + [
            'author_id' => $request->user()->id,
            'semester_id' => Semester::current()?->id,
        ]);

        return back()->with('success', 'Catatan perkembangan berhasil ditambahkan.');
    }

    public function update(Request $request, StudentNote $note)
    {
        $this->authorizeNote($note);
        $note->update($this->validated($request));

        return back()->with('success', 'Catatan berhasil diperbarui.');
    }

    public function destroy(StudentNote $note)
    {
        $this->authorizeNote($note);
        $note->delete();

        return back()->with('success', 'Catatan telah dihapus.');
    }

    protected function authorizeNote(StudentNote $note): void
    {
        $this->authorizeStudent($note->student);
    }

    protected function validated(Request $request): array
    {
        $studentIds = $this->homeroom()->students()->pluck('id')->all();

        return $request->validate([
            'student_id' => ['required', Rule::in($studentIds)],
            'category' => ['required', Rule::in(array_keys(StudentNote::CATEGORIES))],
            'note' => ['required', 'string', 'max:2000'],
            'noted_on' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['student_id' => 'siswa', 'category' => 'kategori', 'note' => 'catatan', 'noted_on' => 'tanggal']);
    }
}
