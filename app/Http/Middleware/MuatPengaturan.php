<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MuatPengaturan
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['sekolah' => [...config('sekolah'), ...Pengaturan::pluck('nilai', 'kunci')->all()]]);

        return $next($request);
    }
}
