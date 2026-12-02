<?php

use App\Http\Controllers\WalletController;
use App\Http\Middleware\EnsureClientRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request) {
    return $request->user()
        ? redirect('/app')
        : response('Client authentication is available through the API.', 401);
})->name('home');

Route::middleware(['auth:web', EnsureClientRole::class])->group(function () {
    Route::get('/app', function () {
        return Inertia::render('features/dashboard/DashboardPage');
    })->name('dashboard');

    Route::get('/app/wallet', WalletController::class)->name('wallet.show');

    Route::redirect('/dashboard', '/app');
});
