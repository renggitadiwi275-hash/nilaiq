<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang memakai kata sandi sementara (dibuat lewat perintah artisan atau
 * diatur ulang admin) wajib mengganti kata sandinya sebelum memakai aplikasi.
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs('profile.*', 'logout', 'theme.update')) {
            return redirect()->route('profile.edit', ['ganti' => 1])
                ->with('info', 'Demi keamanan, ganti kata sandi sementara Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
