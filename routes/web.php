<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\CaregiverProfileController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\SatuSehatController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminAddressController;
use App\Http\Controllers\AdminPatientDataController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ServiceOptionController;
use App\Http\Controllers\Admin\CaregiverServicePriceController;
use App\Http\Controllers\Caregiver\CaregiverServiceController;


Route::post('/api/login', [AuthController::class, 'login']);
Route::post('/api/logout', [AuthController::class, 'logout']);
Route::get('/api/me', [AuthController::class, 'me'])->middleware('auth');
Route::get('/api/menus', [MenuController::class, 'index']);

// Customer Service - Public endpoints
Route::prefix('api/customer-service')->group(function () {
    Route::get('/', [CustomerServiceController::class, 'index']);
    Route::get('/active', [CustomerServiceController::class, 'active']);
    Route::get('/whatsapp', [CustomerServiceController::class, 'whatsappRedirect']);
    Route::get('/{id}', [CustomerServiceController::class, 'show']);
});


Route::prefix('api/satusehat')->group(function () {
    Route::get('/provinsi', [SatuSehatController::class, 'provinsi']);
    Route::get('/kabupaten/{kodeProvinsi}', [SatuSehatController::class, 'kabupaten']);
    Route::get('/kecamatan/{kodeKabupaten}', [SatuSehatController::class, 'kecamatan']);
    Route::get('/kelurahan/{kodeKecamatan}', [SatuSehatController::class, 'kelurahan']);
    Route::get('/fasyankes', [SatuSehatController::class, 'fasyankes']);
});

Route::get('/test-token', function () {
    $service = new \App\Services\SatuSehatService();
    try {
        $token = $service->getAccessToken();
        return response()->json(['token' => $token]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()]);
    }
});

Route::prefix('api/admin')->group(function () {
    Route::get('me', [UserProfileController::class, 'showMe'])->middleware('auth');
    
    //Admin
    Route::post('/admins', [UserProfileController::class, 'storeAdmin']);
    Route::get('/admins', [UserProfileController::class, 'indexAdmins']);
    Route::get('/admins/{id}', [UserProfileController::class, 'showById']);
    Route::put('/admins/{id}', [UserProfileController::class, 'updateById']);
    Route::post('/admins/{id}/photo', [UserProfileController::class, 'updatePhotoById']);
    Route::delete('/admins/{id}', [UserProfileController::class, 'destroyById']);

    // Caregiver
    Route::get('/caregivers', [CaregiverProfileController::class, 'index']);
    Route::get('/caregivers/{id}', [CaregiverProfileController::class, 'showById']);
    Route::put('/caregivers/{id}', [CaregiverProfileController::class, 'updateById']);
    Route::delete('/caregivers/{id}', [CaregiverProfileController::class, 'destroyById']);
    
    // User
    Route::get('/users/search', [AdminUserController::class, 'search']); // harus paling atas
    Route::get('/users', [UserProfileController::class, 'index']);
    Route::get('/users/{id}', [UserProfileController::class, 'showById']);
    Route::put('/users/{id}', [UserProfileController::class, 'updateById']);
    Route::post('/users/{id}/photo', [UserProfileController::class, 'updatePhotoById']); // tambah ini
    Route::delete('/users/{id}', [UserProfileController::class, 'destroyById']);

    // Alamat per user
    Route::get('/users/{id}/addresses', [AdminAddressController::class, 'index']);
    Route::post('/users/{id}/addresses', [AdminAddressController::class, 'store']);

    // CRUD alamat
    Route::get('/addresses/{address}', [AdminAddressController::class, 'show']);
    Route::put('/addresses/{address}', [AdminAddressController::class, 'update']);
    Route::patch('/addresses/{address}', [AdminAddressController::class, 'update']);
    Route::delete('/addresses/{address}', [AdminAddressController::class, 'destroy']);

    // Patient data per user
    Route::get('/users/{id}/patient-data', [AdminPatientDataController::class, 'index']);
    Route::post('/users/{id}/patient-data', [AdminPatientDataController::class, 'store']);

    // CRUD patient data
    Route::get('/patient-data/{patientData}', [AdminPatientDataController::class, 'show']);
    Route::put('/patient-data/{patientData}', [AdminPatientDataController::class, 'update']);
    Route::patch('/patient-data/{patientData}', [AdminPatientDataController::class, 'update']);
    Route::delete('/patient-data/{patientData}', [AdminPatientDataController::class, 'destroy']);

    // Services
    Route::get('/layanan', [ServiceController::class, 'index']);
    Route::post('/layanan', [ServiceController::class, 'store']);
    Route::get('/layanan/{service}', [ServiceController::class, 'show']);
    Route::put('/layanan/{service}', [ServiceController::class, 'update']);
    Route::delete('/layanan/{service}', [ServiceController::class, 'destroy']);

    // Service Options (nested under services)
    Route::get('/layanan/{service}/options', [ServiceOptionController::class, 'index']);
    Route::post('/layanan/{service}/options', [ServiceOptionController::class, 'store']);
    Route::get('/layanan/{service}/options/{option}', [ServiceOptionController::class, 'show']);
    Route::put('/layanan/{service}/options/{option}', [ServiceOptionController::class, 'update']);
    Route::delete('/layanan/{service}/options/{option}', [ServiceOptionController::class, 'destroy']);

    // Harga Khusus per Caregiver
    Route::get('/caregivers/{caregiver}/prices', [CaregiverServicePriceController::class, 'index']);
    Route::post('/caregivers/{caregiver}/prices', [CaregiverServicePriceController::class, 'store']);
    Route::put('/caregivers/{caregiver}/prices/{price}', [CaregiverServicePriceController::class, 'update']);
    Route::delete('/caregivers/{caregiver}/prices/{price}', [CaregiverServicePriceController::class, 'destroy']);
});

Route::prefix('api/caregiver')->group(function () {
    // Pilih layanan yang dikuasai
    Route::get('/layanan', [CaregiverServiceController::class, 'index']);
    Route::put('/layanan', [CaregiverServiceController::class, 'update']);
});

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');