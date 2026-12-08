<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\LearningDocument;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan berkas privat (lampiran tugas, pengumpulan siswa, dokumen guru)
 * setelah memeriksa hak akses setiap role.
 */
class FileController extends Controller
{
    public function show(Request $request, string $type, int $id)
    {
        $user = $request->user();

        [$path, $name] = match ($type) {
            'lampiran' => $this->attachment($user, $id),
            'pengumpulan' => $this->submission($user, $id),
            'dokumen' => $this->document($user, $id),
            default => abort(404),
        };

        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Berkas tidak ditemukan.');

        $fullPath = Storage::disk('local')->path($path);

        if ($request->boolean('download')) {
            return response()->download($fullPath, $name);
        }

        // Pratinjau di dalam aplikasi: hanya PDF, gambar, dan teks yang dapat
        // ditampilkan browser; tipe lain (Word, Excel, ZIP) diarahkan ke unduhan.
        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';
        $previewable = $mime === 'application/pdf' || str_starts_with($mime, 'image/') || $mime === 'text/plain';
        if ($request->boolean('preview') && ! $previewable) {
            return response()->view('files.no-preview', [
                'name' => $name,
                'downloadUrl' => $request->fullUrlWithQuery(['preview' => null, 'download' => 1]),
            ]);
        }

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function attachment(User $user, int $id): array
    {
        $assignment = Assignment::with('teachingAssignment')->findOrFail($id);
        abort_unless($this->canSeeTeaching($user, $assignment->teachingAssignment), 403);

        return [$assignment->attachment_path, $assignment->attachment_name ?? 'lampiran'];
    }

    protected function submission(User $user, int $id): array
    {
        $submission = AssignmentSubmission::with(['assignment.teachingAssignment', 'student'])->findOrFail($id);
        $ta = $submission->assignment->teachingAssignment;

        $allowed = $user->isAdmin()
            || ($user->role === 'siswa' && $user->student?->id === $submission->student_id)
            || ($user->teacher && $ta->teacher_id === $user->teacher->id)
            || ($user->role === 'wali_kelas' && $user->teacher?->homeroomClassroom?->id === $submission->student->classroom_id);

        abort_unless($allowed, 403);

        return [$submission->file_path, $submission->file_name ?? 'pengumpulan'];
    }

    protected function document(User $user, int $id): array
    {
        $document = LearningDocument::with('teachingAssignment')->findOrFail($id);
        abort_unless($this->canSeeTeaching($user, $document->teachingAssignment), 403);

        return [$document->file_path, $document->file_name];
    }

    /** Admin, guru pemilik penugasan, wali kelas & siswa di kelas tersebut. */
    protected function canSeeTeaching(User $user, TeachingAssignment $ta): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if ($user->teacher && $ta->teacher_id === $user->teacher->id) {
            return true;
        }
        if ($user->role === 'wali_kelas' && $user->teacher?->homeroomClassroom?->id === $ta->classroom_id) {
            return true;
        }

        return $user->role === 'siswa' && $user->student?->classroom_id === $ta->classroom_id;
    }
}
