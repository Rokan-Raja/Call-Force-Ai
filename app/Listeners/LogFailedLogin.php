<?php

namespace App\Listeners;

use App\Services\AuditLogService;
use Illuminate\Auth\Events\Failed;

class LogFailedLogin
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function handle(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        $this->audit->log(
            'auth.login_failed',
            'Failed login attempt.',
            properties: ['email' => is_string($email) ? $email : null],
            category: 'auth',
            actorType: 'system',
        );
    }
}
