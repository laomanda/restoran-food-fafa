<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Configuration\Exceptions;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // api: __DIR__.'/../routes/api.php', // kalau kamu pakai
    )
    ->withMiddleware(function (Middleware $middleware) {
        // alias custom
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'audit' => \App\Http\Middleware\AuditActivity::class,
        ]);

        // (opsional) tambahkan global middleware di sini jika perlu:
        // $middleware->append(\App\Http\Middleware\Whatever::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();
