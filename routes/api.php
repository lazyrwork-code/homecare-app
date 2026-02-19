<?php

use App\Http\Controllers\PatientAuthController;
use App\Http\Controllers\PatientProfileController;
use App\Http\Controllers\NurseAuthController;
use App\Http\Controllers\NurseProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('patient')->group(function () {
    Route::post('register', [PatientAuthController::class, 'register']);
    Route::post('verify-otp', [PatientAuthController::class, 'verifyOtp']);
    Route::post('login', [PatientAuthController::class, 'login']);
    Route::post('login/google', [PatientAuthController::class, 'loginWithGoogle']);
    Route::get('terms', [PatientAuthController::class, 'terms']);
    Route::post('forgot-password', [PatientAuthController::class, 'forgotPassword']);
    Route::post('reset-password', [PatientAuthController::class, 'resetPassword']);

    Route::get('auth/google/redirect', [PatientAuthController::class, 'redirectToGoogle']);
    Route::get('auth/google/callback', [PatientAuthController::class, 'handleGoogleCallback']);

    Route::middleware('auth.patient')->group(function () {
        Route::post('logout', [PatientAuthController::class, 'logout']);
        Route::get('profile', [PatientProfileController::class, 'show']);
        Route::put('profile', [PatientProfileController::class, 'update']);
        Route::post('profile/photo', [PatientProfileController::class, 'updatePhoto']);
        Route::delete('account', [PatientProfileController::class, 'destroy']);
    });
});

Route::prefix('nurse')->group(function () {
    Route::post('register', [NurseAuthController::class, 'register']);
    Route::post('login', [NurseAuthController::class, 'login']);
    Route::post('login/google', [NurseAuthController::class, 'loginWithGoogle']);
    Route::post('forgot-password', [NurseAuthController::class, 'forgotPassword']);
    Route::post('reset-password', [NurseAuthController::class, 'resetPassword']);

    Route::middleware('auth.nurse')->group(function () {
        Route::post('logout', [NurseAuthController::class, 'logout']);
        Route::get('profile', [NurseProfileController::class, 'show']);
        Route::put('profile', [NurseProfileController::class, 'update']);
        Route::post('profile/photo', [NurseProfileController::class, 'updatePhoto']);
        Route::delete('account', [NurseProfileController::class, 'destroy']);
    });
});
