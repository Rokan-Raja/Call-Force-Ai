<?php

namespace App\Providers;

use App\Listeners\LogFailedLogin;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Failed::class, LogFailedLogin::class);

        Request::macro('authUser', function (): ?User {
            /** @var Request $this */
            return $this->user('sanctum') ?? $this->user('web');
        });

        Gate::define('view-dashboard', fn (User $user): bool => $user->isStaff());

        Gate::define('view-organizations', fn (User $user): bool => $user->isStaff());

        Gate::define('manage-organizations', fn (User $user): bool => $user->isSuperAdmin() || $user->isSupport());

        Gate::define('manage-agents', fn (User $user): bool => $user->isSuperAdmin() || $user->isSupport());

        Gate::define('view-agents', fn (User $user): bool => $user->isStaff());

        Gate::define('manage-packages', fn (User $user): bool => $user->isSuperAdmin() || $user->isFinance());

        Gate::define('manage-payments', fn (User $user): bool => $user->isSuperAdmin() || $user->isFinance());

        Gate::define('view-finance', fn (User $user): bool => $user->isSuperAdmin() || $user->isFinance());

        Gate::define('manage-campaigns', fn (User $user): bool => $user->isSuperAdmin() || $user->isSupport());

        Gate::define('manage-staff', fn (User $user): bool => $user->isSuperAdmin());

        Gate::define('view-audit-logs', fn (User $user): bool => $user->isSuperAdmin());
    }
}
