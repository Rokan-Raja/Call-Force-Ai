<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public function log(
        string $event,
        ?string $description = null,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null,
    ): AuditLog {
        $user ??= $this->resolveUser();

        return AuditLog::query()->create([
            'user_id' => $user?->getKey(),
            'event' => $event,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $this->ipAddress(),
            'user_agent' => $this->userAgent(),
            'created_at' => now(),
        ]);
    }

    private function resolveUser(): ?User
    {
        foreach (['admin', 'web', 'sanctum'] as $guard) {
            $user = Auth::guard($guard)->user();

            if ($user instanceof User) {
                return $user;
            }
        }

        return null;
    }

    private function ipAddress(): ?string
    {
        $request = app(Request::class);

        return $request?->ip();
    }

    private function userAgent(): ?string
    {
        $request = app(Request::class);

        return $request?->userAgent();
    }
}
