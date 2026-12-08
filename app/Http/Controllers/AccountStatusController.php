<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Halaman status akun untuk guru yang pendaftarannya belum disetujui atau ditolak.
 */
class AccountStatusController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load('teacher.applications.subject', 'teacher.applications.classroom');

        if ($user->isApproved()) {
            return redirect()->route('dashboard');
        }

        return view('auth.status', [
            'user' => $user,
            'applications' => $user->teacher?->applications ?? collect(),
        ]);
    }
}
