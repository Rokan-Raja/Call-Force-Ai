<?php

use App\Http\Controllers\Admin\AdminApiAuthController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\StaffProfileController;
use App\Http\Controllers\AgentApiController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Campaigns\CampaignController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\Onboarding\OnboardingController;
use App\Http\Controllers\Payments\CheckoutController;
use App\Http\Controllers\Payments\StripeWebhookController;
use App\Http\Controllers\WalletApiController;
use App\Http\Middleware\EnsureClientRole;
use App\Http\Middleware\EnsureOnboarded;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:5,1');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware(['token', 'auth:web', EnsureClientRole::class]);
    Route::post('/onboarding', [OnboardingController::class, 'store'])
        ->middleware(['token', 'auth:web', EnsureClientRole::class]);
});

Route::middleware('web')->prefix('admin')->group(function () {
    Route::post('/login', [AdminApiAuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware(['auth:admin', 'staff'])->group(function () {
        Route::post('/logout', [AdminApiAuthController::class, 'logout']);
        Route::get('/me', [StaffProfileController::class, 'show']);
        Route::get('/dashboard', DashboardController::class);
    });
});

Route::post('/webhooks/stripe', StripeWebhookController::class)
    ->name('api.webhooks.stripe');

Route::middleware(['web', 'token', 'auth:web', EnsureClientRole::class, EnsureOnboarded::class])
    ->prefix('v1')
    ->name('api.v1.')
    ->group(function () {
        Route::get('/dashboard', ClientDashboardController::class)->name('client.dashboard');
        Route::get('/wallet', WalletApiController::class)->name('client.wallet');
        Route::get('/agents', AgentApiController::class)->name('agents.index');

        Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
        Route::get('/campaigns/template', [CampaignController::class, 'template'])->name('campaigns.template');
        Route::post('/campaigns/contacts/preview', [CampaignController::class, 'preview'])
            ->name('campaigns.contacts.preview');
        Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
        Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
        Route::post('/campaigns/{campaign}/pause', [CampaignController::class, 'pause'])
            ->name('campaigns.pause');
        Route::post('/campaigns/{campaign}/resume', [CampaignController::class, 'resume'])
            ->name('campaigns.resume');
        Route::post('/campaigns/{campaign}/stop', [CampaignController::class, 'stop'])
            ->name('campaigns.stop');
        Route::get('/campaigns/{campaign}/report', [CampaignController::class, 'report'])
            ->name('campaigns.report');

        Route::post('/payments/checkout', CheckoutController::class)
            ->middleware('throttle:10,1')
            ->name('payments.checkout');
    });

Route::middleware(['web', 'auth:admin', 'staff'])
    ->prefix('v1/admin')
    ->name('api.v1.admin.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');
    });
