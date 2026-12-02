<?php

use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Campaigns\CampaignPageController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\WalletController;
use App\Http\Middleware\EnsureClientRole;
use App\Http\Middleware\EnsureOnboarded;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [PublicController::class, 'landing'])->name('home');
Route::get('/pricing', [PublicController::class, 'pricing'])->name('pricing');
Route::get('/about', [PublicController::class, 'about'])->name('about');

Route::middleware('auth:admin')->group(function () {
    Route::get('/two-factor/challenge', [TwoFactorChallengeController::class, 'show'])
        ->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorChallengeController::class, 'verify'])
        ->name('two-factor.challenge.verify');
});

Route::get('/login', function (Request $request) {
    $user = $request->user();

    if ($user) {
        return redirect($user->isClient() ? '/app' : '/admin');
    }

    return Inertia::render('pages/auth/LoginPage');
})->name('login');

Route::get('/signup', function (Request $request) {
    $user = $request->user();

    if ($user) {
        return redirect($user->isClient() ? '/app' : '/admin');
    }

    return Inertia::render('pages/auth/SignupPage');
})->name('signup');

Route::middleware(['auth:web', EnsureClientRole::class])->group(function () {
    Route::get('/onboarding', fn () => Inertia::render('pages/onboarding/OnboardingPage'))
        ->name('onboarding');

    Route::middleware(EnsureOnboarded::class)->group(function () {
        Route::get('/app', function () {
            return Inertia::render('pages/dashboard/DashboardPage');
        })->name('dashboard');

        Route::get('/app/wallet', WalletController::class)->name('wallet.show');
        Route::get('/app/campaigns', [CampaignPageController::class, 'index'])->name('campaigns.index');
        Route::get('/app/campaigns/create', [CampaignPageController::class, 'create'])->name('campaigns.create');
        Route::get('/app/campaigns/{campaign}', [CampaignPageController::class, 'show'])->name('campaigns.show');
    });

    Route::redirect('/dashboard', '/app');
});
