<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PeranMiddleware
{
    /**
     * Pastikan pengguna terautentikasi, aktif, dan memiliki peran yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$peranDiizinkan): Response
    {
        $pengguna = $request->user();

        if (! $pengguna) {
            return redirect()->guest(route('masuk'));
        }

        if ($pengguna->status_akun !== 'aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('masuk')
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi pengelola.']);
        }

        if (! empty($peranDiizinkan) && ! in_array($pengguna->peran, $peranDiizinkan, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
