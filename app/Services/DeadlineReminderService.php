<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Student;
use Illuminate\Support\Facades\Cache;

/**
 * Pengingat batas pengumpulan tugas. Dijalankan saat siswa membuka beranda,
 * daftar tugas, atau notifikasi (tanpa penjadwal/cron), paling sering sekali
 * per 30 menit per siswa. Setiap tugas hanya diingatkan satu kali (idempoten).
 */
class DeadlineReminderService
{
    public const WINDOW_HOURS = 48;

    public function remind(?Student $student): int
    {
        if (! $student || ! $student->classroom_id || ! $student->user_id) {
            return 0;
        }
        if (! Cache::add('nq-deadline-check-'.$student->id, 1, now()->addMinutes(30))) {
            return 0;
        }

        $submitted = AssignmentSubmission::where('student_id', $student->id)->pluck('assignment_id');

        $due = Assignment::with('teachingAssignment.subject')
            ->whereHas('teachingAssignment', fn ($q) => $q->where('classroom_id', $student->classroom_id))
            ->whereBetween('due_at', [now(), now()->addHours(self::WINDOW_HOURS)])
            ->whereNotIn('id', $submitted)
            ->get();

        $sent = 0;
        foreach ($due as $assignment) {
            $link = '/siswa/tugas/'.$assignment->id;
            $exists = AppNotification::where('user_id', $student->user_id)
                ->where('link', $link)
                ->where('title', 'like', 'Batas pengumpulan%')
                ->exists();
            if ($exists) {
                continue;
            }
            AppNotification::send(
                $student->user_id,
                'Batas pengumpulan: '.$assignment->title,
                ($assignment->teachingAssignment?->subject?->name ?? 'Tugas').' harus dikumpulkan paling lambat '
                    .nq_date($assignment->due_at, 'd F Y H:i').' ('.$assignment->due_at->diffForHumans().').',
                'tugas',
                $link
            );
            $sent++;
        }

        return $sent;
    }
}
