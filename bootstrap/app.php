<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Nama pendek 'role' untuk RoleMiddleware, contoh: ->middleware('role:master')
        // dan 'active' untuk EnsureUserIsActive (user nonaktif langsung dikeluarkan)
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Terlalu banyak percobaan login (throttle:5,1): kembali ke form login dengan pesan bahasa Indonesia
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('login')) {
                return redirect('/login')
                    ->withErrors(['username' => 'Terlalu banyak percobaan login. Coba lagi dalam 1 menit.'])
                    ->withInput($request->only('username'));
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
