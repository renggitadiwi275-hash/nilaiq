<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Teacher;
use App\Models\TeacherApplication;
use App\Services\TeacherApplicationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Persetujuan pendaftaran guru. Pendaftar sendiri yang memilih "Guru" atau
 * "Guru sekaligus Wali Kelas" beserta mapel & kelasnya; admin hanya memeriksa
 * lalu MENYETUJUI atau MENOLAK pendaftaran tersebut (dengan alasan).
 */
class ApprovalController extends Controller
{
    public const FILTERS = [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'semua' => 'Semua',
    ];

    public function index(Request $request)
    {
        $term = trim((string) $request->query('q'));
        $status = array_key_exists($request->query('status'), self::FILTERS) ? $request->query('status') : 'menunggu';

        $teachers = Teacher::query()
            ->with(['user.approver', 'homeroomClassroom'])
            ->withCount([
                'applications as pending_count' => fn ($q) => $q->where('status', 'pending'),
                'applications as teaching_count' => fn ($q) => $q->where('type', 'mengajar'),
            ])
            ->withExists(['applications as asks_homeroom' => fn ($q) => $q->where('type', 'wali_kelas')])
            // Hanya guru yang mendaftar sendiri / mengirim pengajuan (bukan guru yang diinput admin).
            ->where(fn ($q) => $q->has('applications')->orWhereHas('user', fn ($u) => $u->where('approval_status', '!=', 'approved')))
            ->when($status === 'menunggu', fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('user', fn ($u) => $u->where('approval_status', 'pending'))
                ->orWhereHas('applications', fn ($a) => $a->where('status', 'pending'))))
            ->when($status === 'disetujui', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('approval_status', 'approved'))
                ->whereDoesntHave('applications', fn ($a) => $a->where('status', 'pending')))
            ->when($status === 'ditolak', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('approval_status', 'rejected')))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))))
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'menunggu' => Teacher::where(fn ($w) => $w->whereHas('user', fn ($u) => $u->where('approval_status', 'pending'))
                ->orWhereHas('applications', fn ($a) => $a->where('status', 'pending')))->count(),
            'ditolak' => Teacher::whereHas('user', fn ($u) => $u->where('approval_status', 'rejected'))->count(),
        ];

        $history = TeacherApplication::with(['teacher', 'subject', 'classroom', 'reviewer'])
            ->whereIn('status', ['approved', 'rejected'])
            ->latest('reviewed_at')
            ->paginate(8, ['*'], 'riwayat')
            ->withQueryString();

        return view('admin.approvals.index', compact('teachers', 'history', 'status', 'term', 'counts'));
    }

    public function show(Teacher $teacher, TeacherApplicationService $service)
    {
        $teacher->load(['user.approver', 'homeroomClassroom', 'teachingAssignments.subject', 'teachingAssignments.classroom']);

        $applications = TeacherApplication::with(['subject.studyProgram', 'classroom.homeroomTeacher', 'reviewer'])
            ->where('teacher_id', $teacher->id)
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE type WHEN 'wali_kelas' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $conflicts = $applications->where('status', 'pending')
            ->mapWithKeys(fn ($a) => [$a->id => $service->conflict($a)]);

        return view('admin.approvals.show', compact('teacher', 'applications', 'conflicts'));
    }

    public function decide(Request $request, Teacher $teacher, TeacherApplicationService $service)
    {
        $user = $teacher->user;
        abort_unless($user, 404);

        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'reason' => ['nullable', 'required_if:action,reject', 'string', 'max:255'],
        ], [
            'reason.required_if' => 'Tuliskan alasan penolakan agar pendaftar mengetahuinya.',
        ], ['reason' => 'alasan']);

        $admin = $request->user();
        $reason = $data['reason'] ?? null;
        $pending = TeacherApplication::with(['subject', 'classroom.homeroomTeacher', 'teacher'])
            ->where('teacher_id', $teacher->id)->pending()->get();
        $wasPending = ! $user->isApproved();

        if ($data['action'] === 'reject') {
            if ($wasPending) {
                $user->update([
                    'approval_status' => 'rejected',
                    'rejection_note' => $reason,
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                ]);
            }
            $pending->each(fn ($a) => $service->reject($a, $admin, $reason));

            AppNotification::send($user->id,
                $wasPending ? 'Pendaftaran akun guru ditolak' : 'Pengajuan Anda ditolak',
                'Alasan: '.$reason, 'sistem', '/status-akun');

            return redirect()->route('admin.approvals.index', ['status' => $wasPending ? 'ditolak' : 'menunggu'])
                ->with('success', ($wasPending ? 'Pendaftaran ' : 'Pengajuan ').$teacher->name.' ditolak.');
        }

        // Setujui: akun aktif + seluruh pengajuan yang menunggu. Pengajuan yang bentrok
        // (mis. kelas sudah punya wali) ditolak otomatis dengan keterangan bentroknya.
        if ($wasPending) {
            $user->update([
                'approval_status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $admin->id,
                'rejection_note' => null,
            ]);
        }

        $approved = 0;
        $skipped = [];
        foreach ($pending as $application) {
            try {
                $service->approve($application, $admin);
                $approved++;
            } catch (RuntimeException $e) {
                $service->reject($application, $admin, 'Tidak dapat disetujui: '.$e->getMessage());
                $skipped[] = $application->label.' ('.$e->getMessage().')';
            }
        }

        $teacher->refresh()->syncRole();
        $isHomeroom = $teacher->homeroomClassrooms()->exists();

        AppNotification::send($user->id,
            $wasPending ? 'Pendaftaran akun guru disetujui' : 'Pengajuan Anda disetujui',
            ($wasPending ? 'Akun Anda aktif sebagai '.($isHomeroom ? 'guru sekaligus wali kelas' : 'guru').'. ' : '')
                .$approved.' pengajuan disetujui.'.($skipped ? ' Tidak dapat disetujui: '.implode('; ', $skipped) : ''),
            'sistem', '/guru');

        $message = ($wasPending ? 'Pendaftaran '.$teacher->name.' disetujui' : 'Pengajuan '.$teacher->name.' disetujui')
            .' ('.$approved.' pengajuan).';

        return redirect()->route('admin.approvals.show', $teacher)
            ->with($skipped ? 'info' : 'celebrate', $message.($skipped ? ' Ditolak otomatis karena bentrok: '.implode('; ', $skipped) : ''));
    }
}
