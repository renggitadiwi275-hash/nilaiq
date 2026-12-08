<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\File;

/**
 * Menulis daftar akun pengujian ke docs/testing-accounts.local.md.
 * File ini diabaikan Git (.gitignore) sehingga tidak ikut dipublikasikan.
 * Kata sandi diambil dari .env (admin & DEMO_PASSWORD), tidak dari database.
 */
class LocalAccountsDocument
{
    /**
     * @param  array<string,string>  $generated  kata sandi acak yang baru dibuat [username => sandi]
     */
    public function write(array $generated = []): string
    {
        $path = base_path((string) config('nilaiq.accounts_doc', 'docs/testing-accounts.local.md'));
        $adminPasswords = (array) config('nilaiq.admin_passwords', []);
        $demoPassword = (string) config('nilaiq.demo_password', '');
        $appUrl = rtrim((string) config('app.url'), '/');

        $lines = [
            '# Akun Pengujian NILAIQ (LOKAL — JANGAN DIPUBLIKASIKAN)',
            '',
            '> Dibuat otomatis oleh `php artisan nilaiq:admin-awal` pada '.now()->format('d-m-Y H:i').'.',
            '> File ini tercantum di `.gitignore` sehingga tidak ikut ke GitHub. Ganti kata sandi sebelum aplikasi dipublikasikan.',
            '',
            'Halaman masuk: '.$appUrl.'/login (semua peran memakai halaman yang sama; sistem mengenali peran dari database).',
            '',
            '## Admin',
            '',
            '| Nama | NIM | Username | Kata sandi awal | Peran |',
            '|---|---|---|---|---|',
        ];

        foreach (AdminAccountService::FOUNDERS as $founder) {
            $username = $founder['username'];
            $user = User::where('username', $username)->first();
            $password = $generated[$username]
                ?? ((string) ($adminPasswords[$username] ?? '') !== '' ? (string) $adminPasswords[$username] : null);
            $status = ! $user ? ' (belum dibuat)' : (! $user->is_active ? ' (nonaktif)' : '');
            $lines[] = "| {$founder['name']} | {$founder['nim']} | `{$username}` | "
                .($password ? "`{$password}`" : '_tidak diketahui — atur ulang: `php artisan nilaiq:admin '.$username.' --reset`_')
                ." | Admin{$status} |";
        }

        $demoUsers = User::where('email', 'like', '%'.User::DEMO_DOMAIN)
            ->with(['teacher.homeroomClassroom', 'student.classroom'])
            ->orderByRaw("CASE role WHEN 'wali_kelas' THEN 1 WHEN 'guru' THEN 2 WHEN 'siswa' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $lines[] = '';
        $lines[] = '## Akun data contoh';
        $lines[] = '';
        $lines[] = 'Kata sandi semua akun contoh: '.($demoPassword !== '' ? "`{$demoPassword}`" : '_lihat `DEMO_PASSWORD` di `.env`_').' (nilai `DEMO_PASSWORD` di `.env`).';
        $lines[] = '';
        $lines[] = '| Nama | Username | Peran | Keterangan |';
        $lines[] = '|---|---|---|---|';

        foreach ($demoUsers as $user) {
            $info = match ($user->role) {
                'wali_kelas' => 'Guru sekaligus wali kelas '.($user->teacher?->homeroomClassroom?->name ?? '-'),
                'guru' => $user->isApproved() ? 'Guru mata pelajaran' : 'Pendaftaran '.strtolower($user->approval_label),
                'siswa' => 'Kelas '.($user->student?->classroom?->name ?? '-'),
                default => '',
            };
            $role = ['wali_kelas' => 'Guru + Wali Kelas', 'guru' => 'Guru', 'siswa' => 'Siswa'][$user->role] ?? $user->role;
            $lines[] = "| {$user->name} | `{$user->username}` | {$role} | {$info}".($user->is_active ? '' : ' (nonaktif)').' |';
        }

        $lines[] = '';
        $lines[] = 'Akun lain yang dibuat lewat halaman pendaftaran memakai kata sandi pilihan pendaftarnya sendiri.';

        File::ensureDirectoryExists(dirname($path));
        File::put($path, implode("\n", $lines)."\n");

        return $path;
    }
}
