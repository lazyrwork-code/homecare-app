<?php

use App\Http\Controllers\PenggunaAuthController;
use App\Http\Controllers\PenggunaProfileController;
use App\Http\Controllers\CaregiverAuthController;
use App\Http\Controllers\CaregiverProfileController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\PatientDataController;
use App\Http\Controllers\VisitNoteController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PingController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Caregiver\CaregiverServiceController;
use App\Http\Controllers\CustomerServiceController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ChatController;

// Public Information endpoints (no authentication required)
Route::prefix('information')->group(function () {
    Route::get('layanan', [InformationController::class, 'services']);
    Route::get('berita', [InformationController::class, 'articles']);
    Route::get('kebijakan-privasi', [InformationController::class, 'privacyPolicy']);
    Route::get('faq', [InformationController::class, 'faqs']);
    Route::get('metode-pembayaran', [InformationController::class, 'paymentMethods']);
    Route::get('syarat-ketentuan', [InformationController::class, 'termsConditions']);
});

// Public Customer Service endpoints (no authentication required)
Route::prefix('customer-service')->group(function () {
    Route::get('/', [CustomerServiceController::class, 'index']);
    Route::get('/active', [CustomerServiceController::class, 'active']);
    Route::get('/whatsapp', [CustomerServiceController::class, 'whatsappRedirect']);
    Route::get('/{id}', [CustomerServiceController::class, 'show']);
});

Route::prefix('pengguna')->group(function () {
    // Rate limited auth endpoints
    Route::post('register', [PenggunaAuthController::class, 'register'])->middleware('throttle:5,1', 'sanitize'); // 5 attempts per 1 minute
    Route::post('verify-otp', [PenggunaAuthController::class, 'verifyOtp'])->middleware('throttle:10,1'); // 10 attempts per 1 minute
    Route::post('login', [PenggunaAuthController::class, 'login'])->middleware('throttle:10,1'); // 10 attempts per 1 minute
    Route::post('login/google', [PenggunaAuthController::class, 'loginWithGoogle'])->middleware('throttle:10,1');
    Route::get('terms', [PenggunaAuthController::class, 'terms']);
    Route::post('forgot-password', [PenggunaAuthController::class, 'forgotPassword'])->middleware('throttle:5,1'); // 5 attempts per 1 minute
    Route::post('reset-password', [PenggunaAuthController::class, 'resetPassword'])->middleware('throttle:5,1'); // 5 attempts per 1 minute

    Route::get('auth/google/redirect', [PenggunaAuthController::class, 'redirectToGoogle']);
    Route::get('auth/google/callback', [PenggunaAuthController::class, 'handleGoogleCallback']);
    Route::get('/ping', [PingController::class, 'index']);

    Route::middleware('auth.pengguna', 'sanitize')->group(function () {
        Route::post('logout', [PenggunaAuthController::class, 'logout']);
        Route::get('profile', [PenggunaProfileController::class, 'show']);
        Route::put('profile', [PenggunaProfileController::class, 'update']);
        Route::post('profile/photo', [PenggunaProfileController::class, 'updatePhoto']);
        Route::delete('account', [PenggunaProfileController::class, 'destroy']);

        // Patient Data endpoints
        Route::get('patient-data', [PatientDataController::class, 'index']);
        Route::post('patient-data', [PatientDataController::class, 'store']);
        Route::get('patient-data/{patientData}', [PatientDataController::class, 'show']);
        Route::put('patient-data/{patientData}', [PatientDataController::class, 'update']);
        Route::delete('patient-data/{patientData}', [PatientDataController::class, 'destroy']);

        // Order endpoints
        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{id}', [OrderController::class, 'show']);
        Route::get('orders/{id}/status', [OrderController::class, 'status']);
        Route::put('orders/{id}', [OrderController::class, 'update']);
        Route::post('orders/{id}/cancel', [OrderController::class, 'cancel']);
        
        // CK002 - Endpoint Catatan Kunjungan untuk Pasien
        Route::get('orders/{orderId}/visit-notes', [VisitNoteController::class, 'getByOrder']);

        // Rating - User rates Caregiver
        Route::post('orders/{orderId}/ratings', [RatingController::class, 'storeUserToCaregiver']);
    });
});

// Customer Service - Public endpoints
Route::prefix('customer-service')->group(function () {
    Route::get('/', [CustomerServiceController::class, 'index']);
    Route::get('/active', [CustomerServiceController::class, 'active']);
    Route::get('/whatsapp', [CustomerServiceController::class, 'whatsappRedirect']);
    Route::get('/{id}', [CustomerServiceController::class, 'show']);
});

Route::prefix('caregiver')->group(function () {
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
        
        // CK003 - Endpoint Catatan Kunjungan untuk Caregiver
        Route::get('visit-notes', [VisitNoteController::class, 'caregiverIndex']);
        Route::get('visit-notes/{id}', [VisitNoteController::class, 'caregiverShow']);
        Route::post('visit-notes', [VisitNoteController::class, 'caregiverStore']);
        Route::put('visit-notes/{id}', [VisitNoteController::class, 'caregiverUpdate']);

        // Rating - Caregiver rates User
        Route::post('orders/{orderId}/ratings', [RatingController::class, 'storeCaregiverToUser']);
    });
});

Route::prefix('api/caregiver')->group(function () {
    // Pilih layanan yang dikuasai
    Route::get('/layanan', [CaregiverServiceController::class, 'index']);
    Route::put('/layanan', [CaregiverServiceController::class, 'update']);
});


// Generic/Universal Address endpoints (accessible by all authenticated roles)
Route::middleware(['auth.any', 'sanitize'])->group(function () {
    Route::get('addresses', [AddressController::class, 'index']);
    Route::post('addresses', [AddressController::class, 'store']);
    Route::get('addresses/{address}', [AddressController::class, 'show']);
    Route::put('addresses/{address}', [AddressController::class, 'update']);
    Route::delete('addresses/{address}', [AddressController::class, 'destroy']);
});

// Chat endpoints (accessible by User dan Caregiver)
Route::middleware(['auth.any', 'sanitize'])->prefix('chat')->group(function () {
    Route::get('orders/{orderId}/conversation', [ChatController::class, 'getConversationByOrder']);
    Route::get('conversations/{conversation}/messages', [ChatController::class, 'listMessages']);
    Route::post('conversations/{conversation}/messages', [ChatController::class, 'sendMessage']);
    Route::put('messages/{message}', [ChatController::class, 'updateMessage']);
    Route::delete('messages/{message}', [ChatController::class, 'deleteMessage']);
    Route::post('conversations/{conversation}/clear', [ChatController::class, 'clearConversationForSelf']);
});

// CK004 - Endpoint Admin untuk Manajemen Catatan Kunjungan
// Menggunakan auth.any dengan pengecekan role di dalam controller
Route::middleware(['auth.any', 'sanitize'])->prefix('admin')->group(function () {
    Route::get('visit-notes', [VisitNoteController::class, 'adminIndex']);
    Route::get('visit-notes/{id}', [VisitNoteController::class, 'adminShow']);
    Route::post('visit-notes', [VisitNoteController::class, 'adminStore']);
    Route::put('visit-notes/{id}', [VisitNoteController::class, 'adminUpdate']);
    Route::delete('visit-notes/{id}', [VisitNoteController::class, 'adminDestroy']);
});
