<?php

use App\Http\Controllers\PatientAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('patient')->group(function () {
    Route::post('register', [PatientAuthController::class, 'register']);
    Route::post('verify-otp', [PatientAuthController::class, 'verifyOtp']);
    Route::post('login', [PatientAuthController::class, 'login']);
    Route::post('login/google', [PatientAuthController::class, 'loginWithGoogle']);
    Route::post('logout', [PatientAuthController::class, 'logout']);
    Route::get('terms', [PatientAuthController::class, 'terms']);
    Route::post('forgot-password', [PatientAuthController::class, 'forgotPassword']);
    Route::post('reset-password', [PatientAuthController::class, 'resetPassword']);

    Route::get('auth/google/redirect', [PatientAuthController::class, 'redirectToGoogle']);
    Route::get('auth/google/callback', [PatientAuthController::class, 'handleGoogleCallback']);
});
