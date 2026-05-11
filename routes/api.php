<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PenggunaAuthController;
use App\Http\Controllers\PenggunaProfileController;
use App\Http\Controllers\CaregiverAuthController;
use App\Http\Controllers\CaregiverProfileController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\PatientDataController;
use App\Http\Controllers\SatuSehatController;
use App\Http\Controllers\VisitNoteController;
use App\Http\Controllers\PingController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CustomerServiceController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\KeahlianController;
use App\Http\Controllers\Caregiver\CaregiverServiceController;
use App\Http\Controllers\Caregiver\CaregiverScheduleController;

// =============================================
// DIKECUALIKAN dari api.key (OAuth callback)
// =============================================
Route::get('pengguna/auth/google/redirect', [PenggunaAuthController::class, 'redirectToGoogle']);
Route::get('pengguna/auth/google/callback', [PenggunaAuthController::class, 'handleGoogleCallback']);
Route::prefix('wilayah')->group(function () {
    Route::get('/provinsi', [SatuSehatController::class, 'provinsi']);
    Route::get('/kabupaten/{kodeProvinsi}', [SatuSehatController::class, 'kabupaten']);
    Route::get('/kecamatan/{kodeKabupaten}', [SatuSehatController::class, 'kecamatan']);
    Route::get('/kelurahan/{kodeKecamatan}', [SatuSehatController::class, 'kelurahan']);
    Route::get('/fasyankes', [SatuSehatController::class, 'fasyankes']);
});

// TEMPORARY - hapus setelah test
Route::get('/test-broadcast', function () {
    try {
        broadcast(new \App\Events\DataUpdated([
            'type'    => 'schedule.created',
            'user_id' => 1,
            'data'    => ['test' => 'hello dari staging!'],
        ]));
        $broadcastResult = 'ok';
    } catch (\Exception $e) {
        $broadcastResult = $e->getMessage();
    }

    try {
        $pusher = new \Pusher\Pusher(
            config('broadcasting.connections.pusher.key'),
            config('broadcasting.connections.pusher.secret'),
            config('broadcasting.connections.pusher.app_id'),
            [
                'cluster' => config('broadcasting.connections.pusher.options.cluster'),
                'useTLS'  => true,
            ]
        );
        $directResult = $pusher->trigger('homecare-channel', 'data.updated', ['test' => 'direct dari staging!']);
    } catch (\Exception $e) {
        $directResult = $e->getMessage();
    }

    try {
        $ping = \Illuminate\Support\Facades\Http::get('https://api.pusherapp.com')->status();
    } catch (\Exception $e) {
        $ping = $e->getMessage();
    }

    return response()->json([
        'driver'           => config('broadcasting.default'),
        'app_id'           => config('broadcasting.connections.pusher.app_id'),
        'key'              => config('broadcasting.connections.pusher.key'),
        'secret'           => substr(config('broadcasting.connections.pusher.secret'), 0, 5).'*****',
        'cluster'          => config('broadcasting.connections.pusher.options.cluster'),
        'pusher_version'   => \Pusher\Pusher::VERSION,
        'ping_pusher'      => $ping,
        'broadcast_result' => $broadcastResult,
        'direct_result'    => $directResult,
    ]);
});

Route::get('/test-config', function () {
    return response()->json([
        'driver'  => config('broadcasting.default'),
        'app_id'  => config('broadcasting.connections.pusher.app_id'),
        'key'     => config('broadcasting.connections.pusher.key'),
        'secret'  => substr(config('broadcasting.connections.pusher.secret'), 0, 5).'*****',
        'cluster' => config('broadcasting.connections.pusher.options.cluster'),
    ]);
});

Route::get('/test-pusher-direct', function () {
    try {
        $pusher = new \Pusher\Pusher(
            config('broadcasting.connections.pusher.key'),
            config('broadcasting.connections.pusher.secret'),
            config('broadcasting.connections.pusher.app_id'),
            [
                'cluster' => config('broadcasting.connections.pusher.options.cluster'),
                'useTLS'  => true,
                'debug'   => true,
            ]
        );
        $result = $pusher->trigger('homecare-channel', 'data.updated', ['test' => 'hello dari staging!']);
        return response()->json([
            'result'  => $result,
            'app_id'  => config('broadcasting.connections.pusher.app_id'),
            'key'     => config('broadcasting.connections.pusher.key'),
            'cluster' => config('broadcasting.connections.pusher.options.cluster'),
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage(), 'class' => get_class($e)]);
    }
});

Route::get('/test-ping-pusher', function () {
    try {
        $response = \Illuminate\Support\Facades\Http::get('https://api.pusherapp.com');
        return response()->json(['status' => $response->status(), 'ok' => $response->ok()]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()]);
    }
});

// =============================================
// SEMUA ROUTE — Wajib pakai API Key
// =============================================
Route::middleware('api.key')->group(function () {

    // ------------------------------------------
    // Public Information
    // ------------------------------------------
    Route::prefix('information')->group(function () {
        Route::get('berita',              [InformationController::class, 'articles']);
        Route::get('kebijakan-privasi',   [InformationController::class, 'privacyPolicy']);
        Route::get('faq',                 [InformationController::class, 'faqs']);
        Route::get('metode-pembayaran',   [InformationController::class, 'paymentMethods']);
        Route::get('syarat-ketentuan',    [InformationController::class, 'termsConditions']);
    });

    // ------------------------------------------
    // Public Customer Service
    // ------------------------------------------
    Route::prefix('customer-service')->group(function () {
        Route::get('/',          [CustomerServiceController::class, 'index']);
        Route::get('/active',    [CustomerServiceController::class, 'active']);
        Route::get('/whatsapp',  [CustomerServiceController::class, 'whatsappRedirect']);
        Route::get('/{id}',      [CustomerServiceController::class, 'show']);
    });

    // ------------------------------------------
    // Pengguna
    // ------------------------------------------
    Route::prefix('pengguna')->group(function () {

        Route::post('register',                     [PenggunaAuthController::class, 'register'])->middleware('throttle:5,1', 'sanitize');
        Route::post('request-otp',                  [PenggunaAuthController::class, 'requestOtp'])->middleware('throttle:10,1');
        Route::post('verify-otp',                   [PenggunaAuthController::class, 'verifyOtp'])->middleware('throttle:10,1');
        Route::post('login',                        [PenggunaAuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('login/google',                 [PenggunaAuthController::class, 'loginWithGoogle'])->middleware('throttle:10,1');
        Route::get('terms',                         [PenggunaAuthController::class, 'terms']);
        Route::post('forgot-password',              [PenggunaAuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('verify-forgot-password-otp',   [PenggunaAuthController::class, 'verifyForgotPasswordOtp']);
        Route::post('reset-password',               [PenggunaAuthController::class, 'resetPassword'])->middleware('throttle:5,1');
        Route::get('ping',                          [PingController::class, 'index']);

        Route::middleware('auth.pengguna', 'sanitize')->group(function () {
            Route::post('logout',                               [PenggunaAuthController::class, 'logout']);
            Route::get('profile',                              [PenggunaProfileController::class, 'show']);
            Route::match(['PUT', 'POST'], 'profile',           [PenggunaProfileController::class, 'update']);
            Route::post('profile/photo',                       [PenggunaProfileController::class, 'updatePhoto']);
            Route::delete('profile/photo',                     [PenggunaProfileController::class, 'deletePhoto']);
            Route::post('account',                             [PenggunaProfileController::class, 'destroy']);
            Route::post('profile/change-password',             [PenggunaProfileController::class, 'changePassword']);

            Route::get('patient-data',                         [PatientDataController::class, 'index']);
            Route::get('patient-data/relationships',           [PatientDataController::class, 'relationships']);
            Route::post('patient-data',                        [PatientDataController::class, 'store']);
            Route::get('patient-data/{patientData}',           [PatientDataController::class, 'show']);
            Route::match(['PUT', 'POST'], 'patient-data/{patientData}', [PatientDataController::class, 'update']);
            Route::delete('patient-data/{patientData}',        [PatientDataController::class, 'destroy']);

            Route::get('orders',                               [OrderController::class, 'index']);
            Route::post('orders',                              [OrderController::class, 'store']);
            Route::get('orders/{id}',                          [OrderController::class, 'show']);
            Route::get('orders/{id}/status',                   [OrderController::class, 'status']);
            Route::put('orders/{id}',                          [OrderController::class, 'update']);
            Route::post('orders/{id}/cancel',                  [OrderController::class, 'cancel']);
            Route::get('orders/{orderId}/visit-notes',         [VisitNoteController::class, 'getByOrder']);
            Route::post('orders/{orderId}/ratings',            [RatingController::class, 'storeUserToCaregiver']);

            Route::get('layanan',                              [ServiceController::class, 'publicIndex']);
            Route::get('layanan/{service}',                    [ServiceController::class, 'publicShow']);
        });
    });

    // ------------------------------------------
    // Caregiver
    // ------------------------------------------
    Route::prefix('caregiver')->group(function () {

        Route::post('login',                        [CaregiverAuthController::class, 'login']);
        Route::post('forgot-password',              [CaregiverAuthController::class, 'forgotPassword']);
        Route::post('reset-password',               [CaregiverAuthController::class, 'resetPassword']);
        Route::post('verify-forgot-password-otp',   [CaregiverAuthController::class, 'verifyForgotPasswordOtp']);

        Route::get('keahlian',  [KeahlianController::class, 'index']);
        Route::post('keahlian', [KeahlianController::class, 'store']);

        Route::middleware('auth.caregiver', 'sanitize')->group(function () {
            Route::post('logout',                               [CaregiverAuthController::class, 'logout']);
            Route::get('profile',                              [CaregiverProfileController::class, 'show']);
            Route::match(['PUT', 'POST'], 'profile',           [CaregiverProfileController::class, 'update']);
            Route::put('profile/address',                      [CaregiverProfileController::class, 'updateAddress']);
            Route::post('profile/photo',                       [CaregiverProfileController::class, 'updatePhoto']);
            Route::post('profile/change-password',             [CaregiverProfileController::class, 'changePassword']);
            Route::post('account',                             [CaregiverProfileController::class, 'destroy']);

            Route::get('visit-notes',                          [VisitNoteController::class, 'caregiverIndex']);
            Route::get('visit-notes/{id}',                     [VisitNoteController::class, 'caregiverShow']);
            Route::post('visit-notes',                         [VisitNoteController::class, 'caregiverStore']);
            Route::put('visit-notes/{id}',                     [VisitNoteController::class, 'caregiverUpdate']);

            Route::post('orders/{orderId}/ratings',            [RatingController::class, 'storeCaregiverToUser']);

            Route::prefix('schedules')->group(function () {
                Route::get('/',                                         [CaregiverScheduleController::class, 'index']);
                Route::patch('/',                                       [CaregiverScheduleController::class, 'toggleCaregiver']);
                Route::post('/shifts',                                  [CaregiverScheduleController::class, 'store']);
                Route::match(['PUT', 'POST'], '/shifts/{scheduleId}',   [CaregiverScheduleController::class, 'update']);
                Route::delete('/shifts/{scheduleId}',                   [CaregiverScheduleController::class, 'destroy']);
                Route::patch('/shifts/{scheduleId}',                    [CaregiverScheduleController::class, 'toggleShift']);
                Route::patch('/days/{day}',                             [CaregiverScheduleController::class, 'toggleDay']);
            });

            // Layanan caregiver — dipindah ke sini dari luar middleware
            Route::prefix('layanan')->group(function () {
                Route::get('/',                         [CaregiverServiceController::class, 'index']);
                Route::get('/{service}',                [CaregiverServiceController::class, 'show']);
                Route::put('/{service}/langsung',       [CaregiverServiceController::class, 'updateLangsung']);
                Route::put('/{service}/paket',          [CaregiverServiceController::class, 'updatePaket']);
                Route::put('/{service}/paket/{option}', [CaregiverServiceController::class, 'updatePaketOption']);
            });
        });
    });

    // ------------------------------------------
    // Addresses & Chat (semua role)
    // ------------------------------------------
    Route::middleware(['auth.any', 'sanitize'])->group(function () {
        Route::get('addresses',              [AddressController::class, 'index']);
        Route::post('addresses',             [AddressController::class, 'store']);
        Route::get('addresses/{address}',    [AddressController::class, 'show']);
        Route::put('addresses/{address}',    [AddressController::class, 'update']);
        Route::delete('addresses/{address}', [AddressController::class, 'destroy']);
    });

    Route::middleware(['auth.any', 'sanitize'])->prefix('chat')->group(function () {
        Route::get('orders/{orderId}/conversation',             [ChatController::class, 'getConversationByOrder']);
        Route::get('conversations/{conversation}/messages',     [ChatController::class, 'listMessages']);
        Route::post('conversations/{conversation}/messages',    [ChatController::class, 'sendMessage']);
        Route::put('messages/{message}',                        [ChatController::class, 'updateMessage']);
        Route::delete('messages/{message}',                     [ChatController::class, 'deleteMessage']);
        Route::post('conversations/{conversation}/clear',       [ChatController::class, 'clearConversationForSelf']);
    });

    // ------------------------------------------
    // CK004 - Admin Visit Notes
    // ------------------------------------------
    Route::middleware(['auth.any', 'sanitize'])->prefix('admin')->group(function () {
        Route::get('visit-notes',        [VisitNoteController::class, 'adminIndex']);
        Route::get('visit-notes/{id}',   [VisitNoteController::class, 'adminShow']);
        Route::post('visit-notes',       [VisitNoteController::class, 'adminStore']);
        Route::put('visit-notes/{id}',   [VisitNoteController::class, 'adminUpdate']);
        Route::delete('visit-notes/{id}',[VisitNoteController::class, 'adminDestroy']);
    });

});