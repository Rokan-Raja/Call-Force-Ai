<?php

use App\Http\Controllers\Admin\AdminApiAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\StaffProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Payments\CheckoutController;
use App\Http\Controllers\Payments\StripeWebhookController;
use App\Http\Middleware\EnsureClientRole;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware(['auth:web', EnsureClientRole::class]);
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

Route::middleware(['web', 'auth:web', EnsureClientRole::class])
    ->prefix('v1')
    ->name('api.v1.')
    ->group(function () {
        Route::post('/payments/checkout', CheckoutController::class)
            ->middleware('throttle:10,1')
            ->name('payments.checkout');
    });

Route::middleware(['web', 'auth:admin', 'staff'])
    ->prefix('v1/admin')
    ->name('api.v1.admin.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
    });
