<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Badge pencapaian dihitung dari data nilai & tugas yang sebenarnya (bukan dekoratif).
 */
class AchievementService
{
    public static function evaluate(Collection $rows, array $summary, array $competencies, array $tasks): array
    {
        $avg = $summary['average'];
        $vocational = $rows->filter(fn ($r) => $r['subject']->group === 'kejuruan' && $r['effective'] !== null)
            ->pluck('effective');
        $vocAvg = $vocational->count() ? round($vocational->avg(), 2) : null;
        $praktik = $competencies['praktik'] ?? null;
        $proyek = $competencies['proyek'] ?? null;
        $allPassed = $summary['total'] > 0 && $summary['failed'] === 0 && $summary['complete'] === $summary['total'];
        $allOnTime = $tasks['total'] > 0 && $tasks['done'] === $tasks['total'] && $tasks['on_time'] === $tasks['done'];

        $pct = fn (?float $value, float $target) => $value === null ? 0 : (int) min(100, round($value / $target * 100));

        return [
            [
                'key' => 'bintang', 'name' => 'Bintang Kelas', 'icon' => 'star', 'tone' => 'gold',
                'desc' => 'Rata-rata nilai semester minimal 85.',
                'earned' => $avg !== null && $avg >= 85, 'progress' => $pct($avg, 85),
                'value' => $avg !== null ? 'Rata-rata '.nq_num($avg) : 'Belum ada nilai',
            ],
            [
                'key' => 'coder', 'name' => 'Coder Handal', 'icon' => 'code', 'tone' => 'violet',
                'desc' => 'Rata-rata mapel kejuruan minimal 85.',
                'earned' => $vocAvg !== null && $vocAvg >= 85, 'progress' => $pct($vocAvg, 85),
                'value' => $vocAvg !== null ? 'Kejuruan '.nq_num($vocAvg) : 'Belum ada nilai kejuruan',
            ],
            [
                'key' => 'praktik', 'name' => 'Praktikan Teladan', 'icon' => 'flask', 'tone' => 'red',
                'desc' => 'Capaian kompetensi praktik minimal 80%.',
                'earned' => $praktik !== null && $praktik >= 80, 'progress' => $pct($praktik, 80),
                'value' => $praktik !== null ? 'Praktik '.nq_num($praktik).'%' : 'Belum ada nilai praktik',
            ],
            [
                'key' => 'tuntas', 'name' => 'Tuntas Sempurna', 'icon' => 'check', 'tone' => 'green',
                'desc' => 'Semua mata pelajaran mencapai KKM.',
                'earned' => $allPassed,
                'progress' => $summary['total'] ? (int) round($summary['passed'] / $summary['total'] * 100) : 0,
                'value' => $summary['passed'].' dari '.$summary['total'].' mapel tuntas',
            ],
            [
                'key' => 'rajin', 'name' => 'Rajin Mengumpulkan', 'icon' => 'clock', 'tone' => 'teal',
                'desc' => 'Semua tugas semester dikumpulkan tepat waktu.',
                'earned' => $allOnTime, 'progress' => $tasks['progress'],
                'value' => $tasks['done'].' dari '.$tasks['total'].' tugas',
            ],
            [
                'key' => 'proyek', 'name' => 'Proyek Juara', 'icon' => 'rocket', 'tone' => 'blue',
                'desc' => 'Capaian kompetensi proyek minimal 92%.',
                'earned' => $proyek !== null && $proyek >= 92, 'progress' => $pct($proyek, 92),
                'value' => $proyek !== null ? 'Proyek '.nq_num($proyek).'%' : 'Belum ada nilai proyek',
            ],
        ];
    }
}
