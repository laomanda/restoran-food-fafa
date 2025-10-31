<?php

namespace App\Listeners;

use App\Models\AuditLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;

class AuditAuthSubscriber
{
    private function basePayload(): array
    {
        $req = request();
        return [
            'ip'   => $req->ip(),
            'ua'   => (string) $req->userAgent(),
            'url'  => (string) $req->fullUrl(),
            'guard'=> (string) ($req->route()?->getAction('guard') ?? config('auth.defaults.guard')),
        ];
    }

    public function handleLogin(Login $event): void
    {
        AuditLog::create([
            'user_id'        => $event->user->id ?? null,
            'action'         => 'login',
            'reference_type' => 'Auth',
            'reference_id'   => null,
            'payload'        => $this->basePayload() + [
                'role' => $event->user->role ?? null,
            ],
        ]);
    }

    public function handleLogout(Logout $event): void
    {
        AuditLog::create([
            'user_id'        => $event->user->id ?? null,
            'action'         => 'logout',
            'reference_type' => 'Auth',
            'reference_id'   => null,
            'payload'        => $this->basePayload() + [
                'role' => $event->user->role ?? null,
            ],
        ]);
    }

    public function handleFailed(Failed $event): void
    {
        // jangan simpan password!
        $email = $event->credentials['email'] ?? ($event->credentials['username'] ?? null);

        AuditLog::create([
            'user_id'        => null,
            'action'         => 'login_failed',
            'reference_type' => 'Auth',
            'reference_id'   => null,
            'payload'        => $this->basePayload() + [
                'email' => $email ? Str::lower($email) : null,
            ],
        ]);
    }

    public function handleLockout(Lockout $event): void
    {
        AuditLog::create([
            'user_id'        => null,
            'action'         => 'login_lockout',
            'reference_type' => 'Auth',
            'reference_id'   => null,
            'payload'        => $this->basePayload(),
        ]);
    }

    /** Daftar event yang disubscribe */
    public function subscribe($events): void
    {
        $events->listen(Login::class,          [self::class, 'handleLogin']);
        $events->listen(Logout::class,         [self::class, 'handleLogout']);
        $events->listen(Failed::class,         [self::class, 'handleFailed']);
        $events->listen(Lockout::class,        [self::class, 'handleLockout']);
        $events->listen(PasswordReset::class,  [self::class, 'handlePasswordReset']);
        $events->listen(Registered::class,     [self::class, 'handleRegistered']);
    }
}
