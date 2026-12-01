<?php

use App\Http\Controllers\Api\V1\Dashboard\DashboardController;
use Illuminate\Support\Facades\Route;

// Hanya perlu login: isi respons ditentukan izin pengguna (lihat DashboardController).
Route::get('dashboard', [DashboardController::class, 'show']);
