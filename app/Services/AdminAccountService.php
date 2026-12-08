<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Pembuatan akun admin yang aman. Kata sandi awal diambil dari .env
 * (ADMIN_RENGGITA_PASSWORD / ADMIN_ZAHRA_PASSWORD); bila kosong dibuat acak
 * dan wajib diganti saat login pertama. Tidak ada kata sandi admin di kode.
 */
class AdminAccountService
{
    /** Pemilik akun admin NILAIQ (Tim Pengembang). */
    public const FOUNDERS = [
        ['name' => 'Renggita Diwi Rahmanda', 'username' => 'renggita_admin', 'nim' => '2524119'],
        ['name' => 'Zahra Julianti', 'username' => 'zahra_admin', 'nim' => '2524139'],
    ];

    public static function temporaryPassword(): string
    {
        // 14 karakter: huruf + angka, tanpa simbol agar mudah diketik sekali.
        do {
            $password = Str::password(14, true, true, false, false);
        } while (! preg_match('/[A-Za-z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }

    /**
     * Buat akun admin baru, atau atur ulang kata sandinya bila $reset = true.
     *
     * @return array{user: User, password: ?string, status: string}
     */
    public function ensure(string $name, string $username, ?string $email = null, bool $reset = false, ?string $password = null, ?string $nim = null, bool $temporary = true): array
    {
        $user = User::where('username', $username)->first();

        if ($user && $user->role !== 'admin') {
            return ['user' => $user, 'password' => null, 'status' => 'bukan-admin'];
        }

        if ($user && ! $reset) {
            return ['user' => $user, 'password' => null, 'status' => 'sudah-ada'];
        }

        $plain = $password ?? self::temporaryPassword();

        if (! $user) {
            $user = User::create([
                'name' => $name,
                'username' => $username,
                'nim' => $nim,
                'email' => $email,
                'password' => Hash::make($plain),
                'role' => 'admin',
                'is_active' => true,
                'approval_status' => 'approved',
                'must_change_password' => $temporary,
            ]);

            return ['user' => $user, 'password' => $plain, 'status' => 'dibuat'];
        }

        $user->forceFill([
            'password' => Hash::make($plain),
            'must_change_password' => $temporary,
            'is_active' => true,
            'nim' => $user->nim ?? $nim,
        ])->save();

        return ['user' => $user, 'password' => $plain, 'status' => 'diatur-ulang'];
    }
}
