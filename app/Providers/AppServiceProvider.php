<?php

// app/Providers/AppServiceProvider.php
namespace App\Providers;

use App\Models\AuditLog;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // LOGIN
        Event::listen(Login::class, function (Login $event) {
            AuditLog::create([
                'user_id'        => $event->user->id ?? null,
                'action'         => 'login',
                'reference_type' => 'Auth',
                'reference_id'   => null,
                'payload'        => [
                    'role' => $event->user->role ?? null,
                    'ip'   => request()->ip(),
                    'ua'   => (string) request()->userAgent(),
                    'url'  => (string) request()->fullUrl(),
                ],
            ]);
        });

        // LOGOUT
        Event::listen(Logout::class, function (Logout $event) {
            AuditLog::create([
                'user_id'        => $event->user->id ?? null,
                'action'         => 'logout',
                'reference_type' => 'Auth',
                'reference_id'   => null,
                'payload'        => [
                    'role' => $event->user->role ?? null,
                    'ip'   => request()->ip(),
                    'ua'   => (string) request()->userAgent(),
                    'url'  => (string) request()->fullUrl(),
                ],
            ]);
        });

        // (Opsional) LOGIN GAGAL
        Event::listen(Failed::class, function (Failed $event) {
            AuditLog::create([
                'user_id'        => null,
                'action'         => 'login_failed',
                'reference_type' => 'Auth',
                'reference_id'   =>  null,
                'payload'        => [
                    'email' => $event->credentials['email'] ?? ($event->credentials['username'] ?? null),
                    'ip'    => request()->ip(),
                    'ua'    => (string) request()->userAgent(),
                    'url'   => (string) request()->fullUrl(),
                ],
            ]);
        });

        Blade::directive('currency', function ($expression) {
            return "Rp <?php echo number_format($expression, 0, ',', '.'); ?>";
        });
    }
}
