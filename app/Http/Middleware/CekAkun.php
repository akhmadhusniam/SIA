<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Mengeluarkan akun yang dinonaktifkan dan memaksa penggantian password awal. */
class CekAkun
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => 'Akun Anda tidak aktif. Hubungi tata usaha.']);
        }

        if ($request->user()->harus_ganti_password && ! $request->routeIs('password.*', 'logout')) {
            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
