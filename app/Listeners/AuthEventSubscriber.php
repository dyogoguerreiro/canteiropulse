<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;

/** Auditoria de login, falha de login, logout e redefinição de senha (OWASP A09). */
class AuthEventSubscriber
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        }
        $this->audit->log('auth.login', $event->user, userId: $event->user->getAuthIdentifier());
    }

    public function handleFailed(Failed $event): void
    {
        // O e-mail tentado é gravado mascarado (LGPD)
        $this->audit->log('auth.failed', null, new: ['email' => (string) ($event->credentials['email'] ?? '')], userId: $event->user?->getAuthIdentifier());
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            $this->audit->log('auth.logout', $event->user, userId: $event->user->getAuthIdentifier());
        }
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->audit->log('auth.password_reset', $event->user, userId: $event->user->getAuthIdentifier());
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Logout::class => 'handleLogout',
            PasswordReset::class => 'handlePasswordReset',
        ];
    }
}
