<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AdminAccountService;
use App\Services\LocalAccountsDocument;
use Illuminate\Console\Command;

/**
 * Menyiapkan dua akun admin NILAIQ: Renggita Diwi Rahmanda (renggita_admin)
 * dan Zahra Julianti (zahra_admin).
 *
 * - Kata sandi awal diambil dari .env: ADMIN_RENGGITA_PASSWORD, ADMIN_ZAHRA_PASSWORD.
 *   Bila kosong, kata sandi acak dibuat dan wajib diganti saat login pertama.
 * - Aman dijalankan berulang: akun yang sudah ada TIDAK diubah, kecuali diminta
 *   dengan --terapkan-sandi-env (menyetel ulang sandi kedua admin ke nilai .env).
 * - Daftar akun ditulis ke docs/testing-accounts.local.md (tidak ikut Git).
 *
 *   php artisan nilaiq:admin-awal
 *   php artisan nilaiq:admin-awal --terapkan-sandi-env
 *   php artisan nilaiq:admin-awal --nonaktifkan-admin-lain
 */
class FounderAdminsCommand extends Command
{
    protected $signature = 'nilaiq:admin-awal
        {--terapkan-sandi-env : Setel ulang kata sandi kedua admin ke nilai di .env}
        {--nonaktifkan-admin-lain : Nonaktifkan akun admin lain (tidak dihapus) agar hanya dua akun ini yang aktif}';

    protected $description = 'Buat/siapkan akun admin Renggita Diwi Rahmanda dan Zahra Julianti (kata sandi dari .env)';

    public function handle(AdminAccountService $service, LocalAccountsDocument $doc): int
    {
        $passwords = (array) config('nilaiq.admin_passwords', []);
        $generated = [];
        $usernames = [];

        foreach (AdminAccountService::FOUNDERS as $founder) {
            $username = $founder['username'];
            $usernames[] = $username;
            $fromEnv = trim((string) ($passwords[$username] ?? ''));
            $reset = $this->option('terapkan-sandi-env') && $fromEnv !== '';

            $result = $service->ensure(
                $founder['name'], $username,
                reset: $reset,
                password: $fromEnv !== '' ? $fromEnv : null,
                nim: $founder['nim'],
                temporary: $fromEnv === ''
            );

            match ($result['status']) {
                'bukan-admin' => $this->error("Username '{$username}' sudah dipakai akun non-admin. Lewati."),
                'sudah-ada' => $this->info("Akun admin '{$username}' ({$founder['name']}) sudah ada — tidak diubah."),
                'dibuat' => $this->info("Akun admin '{$username}' ({$founder['name']}) dibuat".($fromEnv !== '' ? ' dengan kata sandi dari .env.' : ' dengan kata sandi acak sementara.')),
                default => $this->info("Kata sandi akun '{$username}' disetel ulang ke nilai .env."),
            };

            if ($result['password'] && $fromEnv === '') {
                $generated[$username] = $result['password'];
            }
        }

        if ($this->option('nonaktifkan-admin-lain')) {
            $others = User::where('role', 'admin')->whereNotIn('username', $usernames)->where('is_active', true)->get();
            foreach ($others as $other) {
                $other->update(['is_active' => false]);
                $this->warn("Akun admin lain '{$other->username}' dinonaktifkan (data tetap tersimpan, bisa diaktifkan kembali).");
            }
        }

        $path = $doc->write($generated);
        $this->newLine();
        $this->line('Daftar akun lokal (tidak ikut Git): '.$path);

        return self::SUCCESS;
    }
}
