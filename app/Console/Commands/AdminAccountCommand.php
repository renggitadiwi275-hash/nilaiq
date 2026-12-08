<?php

namespace App\Console\Commands;

use App\Services\AdminAccountService;
use Illuminate\Console\Command;

/**
 * Membuat / mengatur ulang akun admin secara aman dari terminal server.
 *
 *   php artisan nilaiq:admin renggita_admin --name="Renggita Diwi Rahmanda"
 *   php artisan nilaiq:admin zahra_admin --reset          (atur ulang sandi)
 *   php artisan nilaiq:admin zahra_admin --reset --tanya  (ketik sendiri, tidak tampil)
 */
class AdminAccountCommand extends Command
{
    protected $signature = 'nilaiq:admin
        {username : Username akun admin}
        {--name= : Nama lengkap (wajib untuk akun baru)}
        {--email= : Email (opsional)}
        {--reset : Atur ulang kata sandi akun admin yang sudah ada}
        {--tanya : Ketik kata sandi sendiri (tidak ditampilkan) alih-alih dibuat acak}';

    protected $description = 'Buat atau atur ulang akun admin NILAIQ dengan kata sandi sementara yang wajib diganti saat login pertama';

    public function handle(AdminAccountService $service): int
    {
        $username = (string) $this->argument('username');
        $name = (string) ($this->option('name') ?: $username);

        $password = null;
        if ($this->option('tanya')) {
            $password = (string) $this->secret('Kata sandi (min. 8 karakter, huruf & angka)');
            $confirm = (string) $this->secret('Ulangi kata sandi');
            if ($password !== $confirm || strlen($password) < 8 || ! preg_match('/[A-Za-z]/', $password) || ! preg_match('/\d/', $password)) {
                $this->error('Kata sandi tidak cocok atau kurang kuat (min. 8 karakter, berisi huruf dan angka).');

                return self::FAILURE;
            }
        }

        $result = $service->ensure($name, $username, $this->option('email') ?: null, (bool) $this->option('reset'), $password);

        return match ($result['status']) {
            'bukan-admin' => $this->failWith("Username '{$username}' sudah dipakai akun non-admin."),
            'sudah-ada' => $this->done("Akun admin '{$username}' sudah ada. Pakai --reset untuk mengatur ulang kata sandinya.", null),
            default => $this->done("Akun admin '{$username}' ".($result['status'] === 'dibuat' ? 'dibuat' : 'diatur ulang').'.', $password ? null : $result['password']),
        };
    }

    protected function done(string $message, ?string $temporary): int
    {
        $this->info($message);
        if ($temporary) {
            $this->warn('Kata sandi sementara (hanya ditampilkan sekali): '.$temporary);
            $this->line('Wajib diganti saat login pertama.');
        }

        return self::SUCCESS;
    }

    protected function failWith(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
