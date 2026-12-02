<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use PragmaRX\Google2FAQRCode\Google2FA;

class TwoFactorService
{
    public function __construct(
        private readonly Google2FA $engine,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Begin (or resume) a pending setup for the given user.
     *
     * @return array{secret: string, qr_code: string}
     */
    public function startSetup(User $user): array
    {
        abort_unless($user->isStaff(), 403);

        $secret = $user->two_factor_secret;

        if ($secret === null || $user->hasTwoFactorEnabled()) {
            $secret = $this->engine->generateSecretKey();
            $user->forceFill(['two_factor_secret' => $secret])->save();
        }

        return [
            'secret' => $secret,
            'qr_code' => $this->engine->getQRCodeInline(
                config('app.name'),
                $user->email,
                $secret,
            ),
        ];
    }

    public function confirm(User $user, string $code): bool
    {
        abort_unless($user->isStaff(), 403);

        if ($user->two_factor_secret === null || ! $this->engine->verifyKey($user->two_factor_secret, $code)) {
            return false;
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $this->generateRecoveryCodes(),
        ])->save();

        $this->audit->log('two_factor.enabled', 'Two-factor authentication enabled.', $user);

        return true;
    }

    public function disable(User $user): void
    {
        abort_unless($user->isStaff(), 403);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->audit->log('two_factor.disabled', 'Two-factor authentication disabled.', $user);
    }

    public function verify(User $user, string $code): bool
    {
        if ($user->two_factor_secret === null || $code === '') {
            return false;
        }

        if ($this->engine->verifyKey($user->two_factor_secret, $code)) {
            return true;
        }

        return $this->consumeRecoveryCode($user, $code);
    }

    /**
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        abort_unless($user->isStaff(), 403);

        $codes = $this->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        $this->audit->log('two_factor.recovery_regenerated', 'Two-factor recovery codes regenerated.', $user);

        return $codes;
    }

    private function consumeRecoveryCode(User $user, string $code): bool
    {
        $codes = $user->two_factor_recovery_codes ?? [];

        $index = array_search($code, $codes, true);

        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }

    /**
     * @return list<string>
     */
    private function generateRecoveryCodes(int $count = 8): array
    {
        return array_map(
            static fn (): string => strtoupper(Str::random(8)),
            range(1, $count),
        );
    }
}
