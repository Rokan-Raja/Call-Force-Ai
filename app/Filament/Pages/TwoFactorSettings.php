<?php

namespace App\Filament\Pages;

use App\Services\TwoFactorService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class TwoFactorSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Security';

    protected static ?int $navigationSort = 20;

    protected static ?string $title = 'Two-factor authentication';

    protected static string $view = 'filament.pages.two-factor-settings';

    public ?string $setupQr = null;

    public ?string $setupSecret = null;

    public string $confirmCode = '';

    /** @var list<string> */
    public array $recoveryCodes = [];

    public function mount(): void
    {
        $this->loadRecoveryCodes();
    }

    public function beginSetup(TwoFactorService $twoFactor): void
    {
        $setup = $twoFactor->startSetup(Filament::auth()->user());
        $this->setupQr = $setup['qr_code'];
        $this->setupSecret = $setup['secret'];
    }

    public function confirmSetup(TwoFactorService $twoFactor): void
    {
        $user = Filament::auth()->user();

        if ($twoFactor->confirm($user, $this->confirmCode)) {
            $this->confirmCode = '';
            $this->setupQr = null;
            $this->setupSecret = null;
            $this->loadRecoveryCodes();

            Notification::make()
                ->title('Two-factor authentication enabled')
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title('Invalid code')
            ->body('The code entered is not valid. Please try again.')
            ->danger()
            ->send();
    }

    public function disable(TwoFactorService $twoFactor): void
    {
        $twoFactor->disable(Filament::auth()->user());
        $this->recoveryCodes = [];
        $this->setupQr = null;
        $this->setupSecret = null;

        Notification::make()
            ->title('Two-factor authentication disabled')
            ->success()
            ->send();
    }

    public function regenerate(TwoFactorService $twoFactor): void
    {
        $this->recoveryCodes = $twoFactor->regenerateRecoveryCodes(Filament::auth()->user());

        Notification::make()
            ->title('New recovery codes generated')
            ->success()
            ->send();
    }

    private function loadRecoveryCodes(): void
    {
        $this->recoveryCodes = Filament::auth()->user()?->two_factor_recovery_codes ?? [];
    }

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->isStaff() ?? false;
    }
}
