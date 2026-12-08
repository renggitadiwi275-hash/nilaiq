<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\LearningDocument;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    use InteractsWithTeacher;

    public function index(Request $request)
    {
        $term = $request->query('q');

        $documents = LearningDocument::with(['teachingAssignment.subject', 'teachingAssignment.classroom'])
            ->whereIn('teaching_assignment_id', $this->teachingQuery()->pluck('id'))
            ->when($request->filled('penugasan'), fn ($q) => $q->where('teaching_assignment_id', $request->query('penugasan')))
            ->when($request->filled('kategori'), fn ($q) => $q->where('category', $request->query('kategori')))
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('file_name', 'like', "%{$term}%")))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('guru.documents.index', [
            'documents' => $documents,
            'tas' => $this->myAssignments(),
            'totalSize' => LearningDocument::whereIn('teaching_assignment_id', $this->teachingQuery()->pluck('id'))->sum('size'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $this->authorizeTeaching(TeachingAssignment::findOrFail($data['teaching_assignment_id']));
        $file = $request->file('file');

        LearningDocument::create(collect($data)->except('file')->all() + [
            'file_path' => $this->storePrivateFile($file, 'documents'),
            'file_name' => $this->cleanFileName($file),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('celebrate', 'Dokumen "'.$data['title'].'" berhasil diunggah.');
    }

    public function update(Request $request, LearningDocument $document)
    {
        $this->authorizeTeaching($document->teachingAssignment);
        $data = $this->validated($request, false);
        $this->authorizeTeaching(TeachingAssignment::findOrFail($data['teaching_assignment_id']));

        $document->fill(collect($data)->except('file')->all());

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $this->deletePrivateFile($document->file_path);
            $document->fill([
                'file_path' => $this->storePrivateFile($file, 'documents'),
                'file_name' => $this->cleanFileName($file),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
        $document->save();

        return back()->with('success', 'Dokumen berhasil diperbarui.');
    }

    public function destroy(LearningDocument $document)
    {
        $this->authorizeTeaching($document->teachingAssignment);
        $this->deletePrivateFile($document->file_path);
        $document->delete();

        return back()->with('success', 'Dokumen telah dihapus.');
    }

    protected function validated(Request $request, bool $fileRequired): array
    {
        return $request->validate([
            'teaching_assignment_id' => ['required', Rule::in($this->teachingQuery()->pluck('id')->all())],
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(LearningDocument::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => [$fileRequired ? 'required' : 'nullable', 'file', 'max:10240', 'mimes:'.AssignmentController::ALLOWED_MIMES, 'extensions:'.AssignmentController::ALLOWED_MIMES],
        ], [], [
            'teaching_assignment_id' => 'kelas & mapel', 'title' => 'judul', 'category' => 'kategori',
            'description' => 'deskripsi', 'file' => 'berkas',
        ]);
    }
}
