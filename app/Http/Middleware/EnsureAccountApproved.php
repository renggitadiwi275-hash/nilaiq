<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guru yang pendaftarannya belum disetujui (atau ditolak) admin hanya dapat
 * melihat halaman status akun, profil, dan keluar. Mereka belum dapat
 * mengelola nilai maupun data apa pun.
 */
class EnsureAccountApproved
{
    protected array $allowed = [
        'account.status', 'logout', 'profile.*', 'theme.update', 'notifications.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isApproved() && ! $request->routeIs(...$this->allowed)) {
            return redirect()->route('account.status');
        }

        return $next($request);
    }
}
