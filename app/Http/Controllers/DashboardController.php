<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    /**
     * Arahkan pengguna ke dashboard sesuai role. Guru yang juga wali kelas
     * (satu akun) dibawa ke mode yang terakhir dipakai, bawaan: mode guru.
     */
    public function index()
    {
        $user = auth()->user();

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'guru' => redirect()->route('guru.dashboard'),
            'wali_kelas' => redirect()->route(session('teacher_mode') === 'wali' ? 'wali.dashboard' : 'guru.dashboard'),
            'siswa' => redirect()->route('siswa.dashboard'),
            default => abort(403),
        };
    }
}
