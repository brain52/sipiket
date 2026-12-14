<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // 1. Pastikan user sudah login
        if (!auth()->check()) {
            return redirect('/login');
        }

        // 2. Cek apakah role user ada di dalam daftar role yang diizinkan di route
        if (in_array(auth()->user()->role, $roles)) {
            return $next($request);
        }

        // 3. Jika rolenya tidak cocok, tolak aksesnya!
        abort(403, 'Akses Ditolak! Anda tidak memiliki wewenang untuk halaman ini.');
    }
}