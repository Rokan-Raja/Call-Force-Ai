<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuditLogService
{
    /**
     * Keys whose values must never be written to the audit log.
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'token',
        'access_token',
        'refresh_token',
        'api_token',
        'secret',
        'client_secret',
        'card_number',
        'card_cvc',
        'cvc',
        'cvv',
        'ssn',
    ];

    public function log(
        string $event,
        ?string $description = null,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null,
        ?string $category = null,
        ?string $actorType = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): AuditLog {
        $user ??= $this->resolveUser();

        return AuditLog::query()->create([
            'user_id' => $user?->getKey(),
            'actor_type' => $actorType ?? ($user !== null ? AuditLog::ACTOR_USER : AuditLog::ACTOR_SYSTEM),
            'correlation_id' => $this->correlationId(),
            'request_id' => $this->requestId(),
            'event' => $event,
            'category' => $category ?? $this->inferCategory($event),
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $properties === [] ? null : self::sanitize($properties),
            'old_values' => $oldValues === null ? null : self::sanitize($oldValues),
            'new_values' => $newValues === null ? null : self::sanitize($newValues),
            'ip_address' => $this->ipAddress(),
            'user_agent' => $this->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Log only after the surrounding database transaction commits. When no
     * transaction is open the entry is written immediately. Failed attempts
     * should be logged with log() inside the catch path so rollbacks do not
     * hide them.
     */
    public function logAfterCommit(
        string $event,
        ?string $description = null,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null,
        ?string $category = null,
        ?string $actorType = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        $callback = fn (): AuditLog => $this->log(
            $event,
            $description,
            $subject,
            $properties,
            $user,
            $category,
            $actorType,
            $oldValues,
            $newValues,
        );

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($callback);

            return;
        }

        $callback();
    }

    public static function sanitize(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && self::isSensitiveKey($key)) {
                $values[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $values[$key] = self::sanitize($value);
            }
        }

        return $values;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($normalized === $sensitive || str_contains($normalized, $sensitive)) {
                return true;
            }
        }

        return false;
    }

    private function inferCategory(string $event): string
    {
        return match (true) {
            str_starts_with($event, 'payment.'),
            str_starts_with($event, 'wallet.'),
            str_starts_with($event, 'invoice.'),
            str_starts_with($event, 'order.'),
            str_starts_with($event, 'subscription.'),
            str_starts_with($event, 'payout.') => AuditLog::CATEGORY_TRANSACTION,
            str_starts_with($event, 'auth.'),
            str_starts_with($event, 'two_factor.'),
            str_starts_with($event, 'admin_user.') => AuditLog::CATEGORY_AUTH,
            str_starts_with($event, 'organization.'),
            str_starts_with($event, 'onboarding.') => AuditLog::CATEGORY_ORGANIZATION,
            str_starts_with($event, 'webhook.'),
            str_starts_with($event, 'job.'),
            str_starts_with($event, 'command.') => AuditLog::CATEGORY_SYSTEM,
            default => AuditLog::CATEGORY_DOMAIN,
        };
    }

    private function resolveUser(): ?User
    {
        $request = app(Request::class);

        // A bearer token means the request was authenticated as an API client;
        // that token's user must win over any ambient admin/web session cookie.
        if ($request?->bearerToken() !== null) {
            $user = Auth::guard('sanctum')->user();

            if ($user instanceof User) {
                return $user;
            }
        }

        // Livewire requests coming from the Filament admin panel are authenticated
        // through the admin guard, even when a client session cookie also exists.
        if ($this->isAdminPanelRequest($request)) {
            $user = Auth::guard('admin')->user();

            if ($user instanceof User) {
                return $user;
            }
        }

        foreach (['web', 'admin', 'sanctum'] as $guard) {
            $user = Auth::guard($guard)->user();

            if ($user instanceof User) {
                return $user;
            }
        }

        return null;
    }

    private function isAdminPanelRequest(?Request $request): bool
    {
        if ($request === null || $request->header('x-livewire') === null) {
            return false;
        }

        $referer = $request->headers->get('referer');

        if ($referer === null) {
            return false;
        }

        $path = parse_url($referer, PHP_URL_PATH);

        return is_string($path) && str_starts_with($path, '/admin');
    }

    private function correlationId(): ?string
    {
        $request = app(Request::class);

        return $request?->header('X-Correlation-Id')
            ?? $request?->header('X-Request-Id');
    }

    private function requestId(): ?string
    {
        $request = app(Request::class);

        return $request?->header('X-Request-Id');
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
