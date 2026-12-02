<?php

use App\Http\Controllers\Admin\StaffProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:admin', 'staff'])->get('/admin/me', [StaffProfileController::class, 'show']);
