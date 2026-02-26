<?php

use App\Http\Controllers\UserAuthController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\CaregiverAuthController;
use App\Http\Controllers\CaregiverProfileController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\PatientDataController;
use Illuminate\Support\Facades\Route;

Route::prefix('user')->group(function () {
    // Rate limited auth endpoints
    Route::get('profiles', [UserProfileController::class, 'index']);
    Route::post('register', [UserAuthController::class, 'register'])->middleware('throttle:5,1', 'sanitize'); // 5 attempts per 1 minute
    Route::post('verify-otp', [UserAuthController::class, 'verifyOtp'])->middleware('throttle:10,1'); // 10 attempts per 1 minute
    Route::post('login', [UserAuthController::class, 'login'])->middleware('throttle:10,1'); // 10 attempts per 1 minute
    Route::post('login/google', [UserAuthController::class, 'loginWithGoogle'])->middleware('throttle:10,1');
    Route::get('terms', [UserAuthController::class, 'terms']);
    Route::post('forgot-password', [UserAuthController::class, 'forgotPassword'])->middleware('throttle:5,1'); // 5 attempts per 1 minute
    Route::post('reset-password', [UserAuthController::class, 'resetPassword'])->middleware('throttle:5,1'); // 5 attempts per 1 minute

    Route::get('profiles/{id}', [UserProfileController::class, 'showById']);
    Route::put('profiles/{id}', [UserProfileController::class, 'updateById']);
    Route::post('profiles/{id}/photo', [UserProfileController::class, 'updatePhotoById']);
    Route::delete('profiles/{id}', [UserProfileController::class, 'destroyById']);

    Route::get('auth/google/redirect', [UserAuthController::class, 'redirectToGoogle']);
    Route::get('auth/google/callback', [UserAuthController::class, 'handleGoogleCallback']);

    Route::middleware('auth.user', 'sanitize')->group(function () {
        Route::post('logout', [UserAuthController::class, 'logout']);
        Route::get('profile', [UserProfileController::class, 'show']);
        Route::put('profile', [UserProfileController::class, 'update']);
        Route::post('profile/photo', [UserProfileController::class, 'updatePhoto']);
        Route::delete('account', [UserProfileController::class, 'destroy']);

        // Patient Data endpoints
        Route::get('patient-data', [PatientDataController::class, 'index']);
        Route::post('patient-data', [PatientDataController::class, 'store']);
        Route::get('patient-data/{patientData}', [PatientDataController::class, 'show']);
        Route::put('patient-data/{patientData}', [PatientDataController::class, 'update']);
        Route::delete('patient-data/{patientData}', [PatientDataController::class, 'destroy']);
    });
});

Route::prefix('caregiver')->group(function () {
    Route::get('profiles', [CaregiverProfileController::class, 'index']);
    Route::get('profiles/{id}', [CaregiverProfileController::class, 'showById']);
    Route::post('profiles/{id}', [CaregiverProfileController::class, 'updateById']);
    Route::delete('profiles/{id}', [CaregiverProfileController::class, 'destroyById']);
    Route::post('register', [CaregiverAuthController::class, 'register']);
    Route::post('login', [CaregiverAuthController::class, 'login']);
    Route::post('login/google', [CaregiverAuthController::class, 'loginWithGoogle']);
    Route::post('forgot-password', [CaregiverAuthController::class, 'forgotPassword']);
    Route::post('reset-password', [CaregiverAuthController::class, 'resetPassword']);

    Route::middleware('auth.caregiver', 'sanitize')->group(function () {
        Route::post('logout', [CaregiverAuthController::class, 'logout']);
        Route::get('profile', [CaregiverProfileController::class, 'show']);
        Route::put('profile', [CaregiverProfileController::class, 'update']);
        Route::post('profile/photo', [CaregiverProfileController::class, 'updatePhoto']);
        Route::delete('account', [CaregiverProfileController::class, 'destroy']);
    });
});

// Generic/Universal Address endpoints (accessible by all authenticated roles: User & Caregiver)
Route::middleware(['auth.any', 'sanitize'])->group(function () {
    Route::get('addresses', [AddressController::class, 'index']);
    Route::post('addresses', [AddressController::class, 'store']);
    Route::get('addresses/{address}', [AddressController::class, 'show']);
    Route::put('addresses/{address}', [AddressController::class, 'update']);
    Route::delete('addresses/{address}', [AddressController::class, 'destroy']);
});
