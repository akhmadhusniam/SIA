<?php

use App\Http\Middleware\CekAkun;
use App\Http\Middleware\CekRole;
use App\Http\Middleware\MuatPengaturan;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [MuatPengaturan::class]);
        $middleware->alias([
            'role' => CekRole::class,
            'akun' => CekAkun::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Pelanggaran foreign key/unique: data masih dipakai atau sudah ada, bukan error 500.
        $exceptions->render(function (QueryException $e, Request $request) {
            if ((string) $e->getCode() === '23000' && ! $request->isMethod('GET')) {
                return back()->withInput($request->except('password'))->with('gagal', $request->isMethod('DELETE')
                    ? 'Data tidak bisa dihapus karena masih dipakai data lain.'
                    : 'Data tidak tersimpan karena sudah ada atau bentrok dengan data lain.');
            }
        });
    })->create();
