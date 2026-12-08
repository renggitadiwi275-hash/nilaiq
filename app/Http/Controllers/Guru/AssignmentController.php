<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Concerns\InteractsWithTeacher;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    use InteractsWithTeacher;

    public const ALLOWED_MIMES = 'pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,jpg,jpeg,png,txt';

    public function index(Request $request)
    {
        $tas = $this->myAssignments();
        $term = $request->query('q');

        $assignments = Assignment::with(['teachingAssignment.subject', 'teachingAssignment.classroom'])
            ->withCount(['submissions', 'submissions as graded_count' => fn ($q) => $q->whereNotNull('score')])
            ->whereIn('teaching_assignment_id', $this->teachingQuery()->pluck('id'))
            ->when($request->filled('penugasan'), fn ($q) => $q->where('teaching_assignment_id', $request->query('penugasan')))
            ->when($request->query('status') === 'aktif', fn ($q) => $q->where('due_at', '>=', now()))
            ->when($request->query('status') === 'selesai', fn ($q) => $q->where('due_at', '<', now()))
            ->when($term, fn ($q) => $q->where('title', 'like', "%{$term}%"))
            ->orderByDesc('due_at')
            ->paginate(10)
            ->withQueryString();

        $classSizes = Student::where('status', 'aktif')
            ->selectRaw('classroom_id, COUNT(*) as total')->groupBy('classroom_id')->pluck('total', 'classroom_id');

        return view('guru.assignments.index', compact('assignments', 'tas', 'classSizes'));
    }

    public function create(Request $request)
    {
        return view('guru.assignments.form', [
            'assignment' => new Assignment([
                'teaching_assignment_id' => $request->query('penugasan'),
                'aspect' => 'praktik',
                'due_at' => now()->addWeek()->setTime(23, 59),
            ]),
            'tas' => $this->myAssignments(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $ta = $this->authorizeTeaching(TeachingAssignment::findOrFail($data['teaching_assignment_id']));

        $assignment = new Assignment(collect($data)->except('attachment')->all());
        $assignment->created_by = $request->user()->id;

        if ($request->hasFile('attachment')) {
            $assignment->attachment_path = $this->storePrivateFile($request->file('attachment'), 'assignments');
            $assignment->attachment_name = $this->cleanFileName($request->file('attachment'));
        }
        $assignment->save();

        AppNotification::send(
            Student::where('classroom_id', $ta->classroom_id)->where('status', 'aktif')->pluck('user_id'),
            'Tugas baru: '.$assignment->title,
            $ta->subject->name.' · kumpulkan sebelum '.nq_date($assignment->due_at, 'd M Y H:i'),
            'tugas',
            '/siswa/tugas/'.$assignment->id
        );

        return redirect()->route('guru.assignments.show', $assignment)
            ->with('celebrate', 'Tugas "'.$assignment->title.'" berhasil dibuat dan siswa telah diberi notifikasi.');
    }

    public function show(Assignment $assignment)
    {
        $ta = $this->authorizeTeaching($assignment->teachingAssignment);
        $submissions = $assignment->submissions()->get()->keyBy('student_id');
        $students = Student::where('classroom_id', $ta->classroom_id)->where('status', 'aktif')->orderBy('name')->get();

        return view('guru.assignments.show', compact('assignment', 'ta', 'submissions', 'students'));
    }

    public function edit(Assignment $assignment)
    {
        $this->authorizeTeaching($assignment->teachingAssignment);

        return view('guru.assignments.form', ['assignment' => $assignment, 'tas' => $this->myAssignments()]);
    }

    public function update(Request $request, Assignment $assignment)
    {
        $this->authorizeTeaching($assignment->teachingAssignment);
        $data = $this->validated($request);
        $this->authorizeTeaching(TeachingAssignment::findOrFail($data['teaching_assignment_id']));

        $assignment->fill(collect($data)->except('attachment')->all());

        if ($request->hasFile('attachment')) {
            $this->deletePrivateFile($assignment->attachment_path);
            $assignment->attachment_path = $this->storePrivateFile($request->file('attachment'), 'assignments');
            $assignment->attachment_name = $this->cleanFileName($request->file('attachment'));
        } elseif ($request->boolean('remove_attachment')) {
            $this->deletePrivateFile($assignment->attachment_path);
            $assignment->attachment_path = null;
            $assignment->attachment_name = null;
        }
        $assignment->save();

        return redirect()->route('guru.assignments.show', $assignment)->with('success', 'Tugas berhasil diperbarui.');
    }

    public function destroy(Assignment $assignment)
    {
        $this->authorizeTeaching($assignment->teachingAssignment);

        DB::transaction(function () use ($assignment) {
            foreach ($assignment->submissions as $submission) {
                $this->deletePrivateFile($submission->file_path);
            }
            $this->deletePrivateFile($assignment->attachment_path);
            $assignment->delete();
        });

        return redirect()->route('guru.assignments.index')->with('success', 'Tugas beserta berkas pengumpulannya telah dihapus.');
    }

    public function grade(Request $request, Assignment $assignment, AssignmentSubmission $submission)
    {
        $this->authorizeTeaching($assignment->teachingAssignment);
        abort_unless($submission->assignment_id === $assignment->id, 404);

        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ], [], ['score' => 'nilai', 'feedback' => 'umpan balik']);

        $submission->update($data + ['graded_at' => now()]);

        AppNotification::send(
            $submission->student->user_id,
            'Tugas dinilai: '.$assignment->title,
            'Nilai kamu '.nq_num($data['score']).'. '.($data['feedback'] ? 'Ada umpan balik dari guru.' : ''),
            'tugas',
            '/siswa/tugas/'.$assignment->id
        );

        return back()->with('success', 'Nilai tugas '.$submission->student->name.' tersimpan.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'teaching_assignment_id' => ['required', Rule::in($this->teachingQuery()->pluck('id')->all())],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'aspect' => ['required', 'in:teori,praktik,proyek'],
            'due_at' => ['required', 'date'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:'.self::ALLOWED_MIMES, 'extensions:'.self::ALLOWED_MIMES],
            'remove_attachment' => ['nullable', 'boolean'],
        ], [], [
            'teaching_assignment_id' => 'kelas & mapel', 'title' => 'judul', 'description' => 'deskripsi',
            'aspect' => 'aspek', 'due_at' => 'tenggat', 'attachment' => 'lampiran',
        ]);
    }
}
