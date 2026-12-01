<?php

use App\Http\Middleware\EnsureClientRole;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/app')->name('home');

Route::middleware(['auth:web', EnsureClientRole::class])->group(function () {
    Route::get('/app', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    Route::redirect('/dashboard', '/app');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
