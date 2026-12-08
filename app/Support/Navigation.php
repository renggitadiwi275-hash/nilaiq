<?php

namespace App\Support;

use App\Models\Teacher;
use App\Models\User;

/**
 * Menu sidebar untuk setiap role.
 * Setiap item: label, route, icon, active (pola nama route untuk status aktif), badge (opsional).
 *
 * Guru dan wali kelas memakai SATU akun. Guru yang disetujui sebagai wali kelas
 * mendapat dua mode yang bisa ditukar dari sidebar: "Guru" (menu mengajar) dan
 * "Wali Kelas" (menu kelas perwalian). Menu tidak digandakan.
 */
class Navigation
{
    public static function for(User $user): array
    {
        if ($user->role === 'admin') {
            return self::admin();
        }
        if ($user->role === 'siswa') {
            return self::siswa();
        }
        if ($user->isTeacher() && ! $user->isApproved()) {
            return self::pending();
        }
        if ($user->isTeacher()) {
            return $user->isHomeroom() && self::teacherMode($user) === 'wali' ? self::wali() : self::guru();
        }

        return [];
    }

    /**
     * Mode aktif untuk guru yang juga wali kelas: mengikuti halaman yang sedang
     * dibuka (guru.* / wali.*), atau mode terakhir untuk halaman umum (profil, notifikasi).
     */
    public static function teacherMode(User $user): string
    {
        if (! $user->isHomeroom()) {
            return 'guru';
        }

        $request = request();
        if ($request->routeIs('wali.*')) {
            $mode = 'wali';
        } elseif ($request->routeIs('guru.*')) {
            $mode = 'guru';
        } else {
            return $request->hasSession() ? (string) $request->session()->get('teacher_mode', 'guru') : 'guru';
        }

        if ($request->hasSession()) {
            $request->session()->put('teacher_mode', $mode);
        }

        return $mode;
    }

    protected static function item(string $label, string $route, string $icon, ?string $active = null, ?int $badge = null): array
    {
        return ['label' => $label, 'route' => $route, 'icon' => $icon, 'active' => $active ?? $route, 'badge' => $badge ?: null];
    }

    protected static function admin(): array
    {
        $pendingTeachers = Teacher::where(function ($q) {
            $q->whereHas('user', fn ($u) => $u->where('approval_status', 'pending'))
                ->orWhereHas('applications', fn ($a) => $a->where('status', 'pending'));
        })->count();

        return [
            ['title' => null, 'items' => [
                self::item('Beranda', 'admin.dashboard', 'home'),
                self::item('Persetujuan', 'admin.approvals.index', 'user-check', 'admin.approvals.*', $pendingTeachers),
            ]],
            ['title' => 'Data Master', 'items' => [
                self::item('Data Siswa', 'admin.siswa.index', 'users', 'admin.siswa.*'),
                self::item('Data Guru', 'admin.guru.index', 'briefcase', 'admin.guru.*'),
                self::item('Data Kelas', 'admin.kelas.index', 'layers', 'admin.kelas.*'),
                self::item('Program Keahlian', 'admin.program-keahlian.index', 'grid', 'admin.program-keahlian.*'),
                self::item('Mata Pelajaran', 'admin.mapel.index', 'book', 'admin.mapel.*'),
                self::item('Tahun Ajaran', 'admin.tahun-ajaran.index', 'calendar', 'admin.tahun-ajaran.*|admin.semester.*'),
                self::item('Penugasan Guru', 'admin.penugasan.index', 'clipboard-list', 'admin.penugasan.*'),
            ]],
            ['title' => 'Sistem', 'items' => [
                self::item('Akun Pengguna', 'admin.pengguna.index', 'key', 'admin.pengguna.*'),
                self::item('Laporan PDF', 'admin.reports.index', 'file-text', 'admin.reports.*'),
                self::item('Tim Pengembang', 'admin.tim-pengembang.index', 'award', 'admin.tim-pengembang.*'),
                self::item('Pengaturan', 'admin.settings.edit', 'settings', 'admin.settings.*'),
            ]],
        ];
    }

    protected static function guru(): array
    {
        return [
            ['title' => null, 'items' => [
                self::item('Beranda', 'guru.dashboard', 'home'),
                self::item('Kelas & Mapel', 'guru.teaching.index', 'layers', 'guru.teaching.*'),
                self::item('Input Nilai', 'guru.grades.choose', 'clipboard', 'guru.grades.*'),
                self::item('Komponen & Bobot', 'guru.components.choose', 'sliders', 'guru.components.*'),
                self::item('Tugas', 'guru.assignments.index', 'check-square', 'guru.assignments.*'),
                self::item('Dokumen', 'guru.documents.index', 'folder', 'guru.documents.*'),
                self::item('Analisis Hasil', 'guru.analysis.index', 'bar-chart', 'guru.analysis.*'),
                self::item('Remedial', 'guru.remedials.index', 'calendar-check', 'guru.remedials.*'),
                self::item('Rekap Nilai', 'guru.recap.index', 'file-text', 'guru.recap.*'),
                self::item('Pengajuan', 'guru.applications.index', 'send', 'guru.applications.*'),
            ]],
        ];
    }

    protected static function wali(): array
    {
        return [
            ['title' => null, 'items' => [
                self::item('Beranda Wali', 'wali.dashboard', 'home'),
                self::item('Siswa Kelas', 'wali.students.index', 'users', 'wali.students.*'),
                self::item('Monitoring Nilai', 'wali.monitoring', 'trending-up'),
                self::item('Ketuntasan', 'wali.completeness', 'pie-chart'),
                self::item('Catatan Siswa', 'wali.notes.index', 'message', 'wali.notes.*'),
                self::item('Rapor', 'wali.report-cards.index', 'file-text', 'wali.report-cards.*'),
            ]],
        ];
    }

    /** Guru yang pendaftarannya belum disetujui hanya melihat status akun & profil. */
    protected static function pending(): array
    {
        return [
            ['title' => null, 'items' => [
                self::item('Status Akun', 'account.status', 'clock'),
                self::item('Profil', 'profile.edit', 'user'),
            ]],
        ];
    }

    protected static function siswa(): array
    {
        return [
            ['title' => null, 'items' => [
                self::item('Beranda', 'siswa.dashboard', 'home'),
                self::item('Nilai Saya', 'siswa.grades', 'clipboard'),
                self::item('Progress Belajar', 'siswa.progress', 'trending-up'),
                self::item('Tugas', 'siswa.assignments.index', 'check-square', 'siswa.assignments.*'),
                self::item('Evaluasi & Remedial', 'siswa.evaluation', 'calendar-check'),
                self::item('Rapor', 'siswa.report-card', 'file-text', 'siswa.report-card*'),
                self::item('Pencapaian', 'siswa.achievements', 'award'),
                self::item('Profil', 'profile.edit', 'user'),
            ]],
        ];
    }
}
