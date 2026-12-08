<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\GradeHistory;
use App\Models\ReportCard;
use App\Models\TeacherApplication;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Aktivitas terbaru sekolah yang diambil dari data nyata: pendaftaran akun,
 * keputusan persetujuan, perubahan nilai, tugas baru, dan validasi rapor.
 */
class ActivityFeedService
{
    /** @return Collection<int, array{icon:string, tone:string, text:string, at:\Carbon\CarbonInterface}> */
    public function latest(int $limit = 7): Collection
    {
        $items = collect();

        foreach (User::whereIn('role', ['guru', 'wali_kelas', 'siswa'])->latest()->limit($limit)->get() as $u) {
            $items->push([
                'icon' => 'users', 'tone' => 'tone-blue', 'at' => $u->created_at,
                'text' => ($u->role === 'siswa' ? 'Siswa baru: ' : 'Pendaftaran guru: ').$u->name,
            ]);
        }

        foreach (TeacherApplication::with(['teacher', 'reviewer', 'subject', 'classroom'])->whereNotNull('reviewed_at')->latest('reviewed_at')->limit($limit)->get() as $a) {
            $items->push([
                'icon' => $a->status === 'approved' ? 'user-check' : 'x-circle',
                'tone' => $a->status === 'approved' ? 'tone-green' : 'tone-red',
                'at' => $a->reviewed_at,
                'text' => ($a->reviewer?->first_name ?? 'Admin').' '.($a->status === 'approved' ? 'menyetujui' : 'menolak').' '.$a->label.' — '.($a->teacher?->name ?? '-'),
            ]);
        }

        foreach (GradeHistory::with(['changer', 'teachingAssignment.subject', 'teachingAssignment.classroom'])->latest()->limit($limit)->get() as $h) {
            $ta = $h->teachingAssignment;
            $items->push([
                'icon' => 'edit', 'tone' => 'tone-purple', 'at' => $h->created_at,
                'text' => ($h->changer?->first_name ?? 'Guru').' '.strtolower($h->action_label).' nilai '.$h->component_name.' · '.($ta?->subject?->name ?? '').' '.($ta?->classroom?->name ?? ''),
            ]);
        }

        foreach (Assignment::with(['teachingAssignment.subject', 'teachingAssignment.classroom'])->latest()->limit($limit)->get() as $t) {
            $items->push([
                'icon' => 'check-square', 'tone' => 'tone-pink', 'at' => $t->created_at,
                'text' => 'Tugas baru: '.$t->title.' · '.($t->teachingAssignment?->classroom?->name ?? ''),
            ]);
        }

        foreach (ReportCard::with(['student.classroom'])->whereNotNull('validated_at')->latest('validated_at')->limit($limit)->get() as $r) {
            $items->push([
                'icon' => 'file-text', 'tone' => 'tone-orange', 'at' => $r->validated_at,
                'text' => 'Rapor divalidasi: '.($r->student?->name ?? '-').' · '.($r->student?->classroom?->name ?? ''),
            ]);
        }

        return $items->filter(fn ($i) => $i['at'] !== null)->sortByDesc('at')->take($limit)->values();
    }
}
