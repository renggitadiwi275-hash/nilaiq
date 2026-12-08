<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Concerns\InteractsWithStudent;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Guru\AssignmentController as TeacherAssignments;
use App\Models\AppNotification;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\LearningDocument;
use App\Models\Semester;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    use InteractsWithStudent;

    public function index(Request $request, \App\Services\DeadlineReminderService $reminders)
    {
        $student = $this->student();
        $reminders->remind($student);
        $semester = Semester::current();
        $term = $request->query('q');
        $status = $request->query('status');

        $base = Assignment::query()
            ->whereHas('teachingAssignment', fn ($q) => $q->where('classroom_id', $student->classroom_id)
                ->when($semester, fn ($w) => $w->where('semester_id', $semester->id)));

        $submittedIds = AssignmentSubmission::where('student_id', $student->id)->pluck('assignment_id');

        $assignments = (clone $base)
            ->with(['teachingAssignment.subject', 'teachingAssignment.teacher'])
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
                ->orWhereHas('teachingAssignment.subject', fn ($s) => $s->where('name', 'like', "%{$term}%"))))
            ->when($status === 'belum', fn ($q) => $q->whereNotIn('id', $submittedIds)->where('due_at', '>=', now()))
            ->when($status === 'terlambat', fn ($q) => $q->whereNotIn('id', $submittedIds)->where('due_at', '<', now()))
            ->when($status === 'selesai', fn ($q) => $q->whereIn('id', $submittedIds))
            ->orderByRaw('CASE WHEN due_at >= ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('due_at')
            ->paginate(8)
            ->withQueryString();

        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))->get()->keyBy('assignment_id');

        $all = (clone $base)->get(['id', 'due_at']);
        $counts = [
            'total' => $all->count(),
            'selesai' => $all->whereIn('id', $submittedIds)->count(),
            'belum' => $all->whereNotIn('id', $submittedIds)->filter(fn ($a) => $a->due_at->isFuture())->count(),
            'terlambat' => $all->whereNotIn('id', $submittedIds)->filter(fn ($a) => $a->due_at->isPast())->count(),
        ];

        $documents = LearningDocument::with('teachingAssignment.subject')
            ->whereHas('teachingAssignment', fn ($q) => $q->where('classroom_id', $student->classroom_id))
            ->latest()->limit(6)->get();

        return view('siswa.assignments.index', compact('assignments', 'submissions', 'counts', 'documents'));
    }

    public function show(Assignment $assignment)
    {
        $student = $this->student();
        $this->authorizeAssignment($assignment);
        $assignment->load(['teachingAssignment.subject', 'teachingAssignment.teacher']);

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->first();

        return view('siswa.assignments.show', compact('assignment', 'submission'));
    }

    public function submit(Request $request, Assignment $assignment)
    {
        $student = $this->student();
        $this->authorizeAssignment($assignment);

        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:'.TeacherAssignments::ALLOWED_MIMES, 'extensions:'.TeacherAssignments::ALLOWED_MIMES],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['file' => 'berkas tugas', 'note' => 'catatan']);

        $submission = AssignmentSubmission::firstOrNew(['assignment_id' => $assignment->id, 'student_id' => $student->id]);

        if ($submission->exists && $submission->score !== null) {
            return back()->with('error', 'Tugas sudah dinilai sehingga tidak dapat dikumpulkan ulang.');
        }

        $this->deletePrivateFile($submission->file_path);
        $file = $request->file('file');

        $submission->fill([
            'file_path' => $this->storePrivateFile($file, 'submissions'),
            'file_name' => $this->cleanFileName($file),
            'file_size' => $file->getSize(),
            'note' => $request->input('note'),
            'submitted_at' => now(),
        ])->save();

        $teacherUserId = $assignment->teachingAssignment->teacher?->user_id;
        AppNotification::send(
            $teacherUserId,
            'Pengumpulan baru: '.$assignment->title,
            $student->name.' telah mengumpulkan tugas'.($assignment->isOverdue() ? ' (terlambat).' : '.'),
            'tugas',
            '/guru/tugas/'.$assignment->id
        );

        return redirect()->route('siswa.assignments.show', $assignment)
            ->with('celebrate', $assignment->isOverdue()
                ? 'Tugas terkumpul (terlambat). Tetap semangat!'
                : 'Hore! Tugas "'.$assignment->title.'" berhasil dikumpulkan.');
    }

    public function cancel(Assignment $assignment)
    {
        $student = $this->student();
        $this->authorizeAssignment($assignment);

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)->where('student_id', $student->id)->firstOrFail();

        if ($submission->score !== null || $assignment->isOverdue()) {
            return back()->with('error', 'Pengumpulan tidak dapat dibatalkan (sudah dinilai atau melewati tenggat).');
        }

        $this->deletePrivateFile($submission->file_path);
        $submission->delete();

        return back()->with('success', 'Pengumpulan dibatalkan. Kamu dapat mengunggah ulang sebelum tenggat.');
    }

    protected function authorizeAssignment(Assignment $assignment): void
    {
        abort_unless(
            $assignment->teachingAssignment && $assignment->teachingAssignment->classroom_id === $this->student()->classroom_id,
            403,
            'Tugas ini bukan untuk kelasmu.'
        );
    }
}
