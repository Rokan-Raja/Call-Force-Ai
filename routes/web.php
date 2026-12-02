<?php

use App\Http\Controllers\WalletController;
use App\Http\Middleware\EnsureClientRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request) {
    $user = $request->user();

    return $user
        ? redirect($user->isClient() ? '/app' : '/admin')
        : redirect()->route('login');
})->name('home');

Route::get('/login', function (Request $request) {
    $user = $request->user();

    if ($user) {
        return redirect($user->isClient() ? '/app' : '/admin');
    }

    return Inertia::render('features/auth/LoginPage');
})->name('login');

Route::middleware(['auth:web', EnsureClientRole::class])->group(function () {
    Route::get('/app', function () {
        return Inertia::render('features/dashboard/DashboardPage');
    })->name('dashboard');

    Route::get('/app/wallet', WalletController::class)->name('wallet.show');

    Route::redirect('/dashboard', '/app');
});
