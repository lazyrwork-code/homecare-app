<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\CaregiverProfileController;
use App\Http\Controllers\SatuSehatController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CustomerServiceController;
use App\Http\Controllers\AdminAddressController;
use App\Http\Controllers\AdminPatientDataController;
use App\Http\Controllers\AdminWebProfileController;
use App\Http\Controllers\CaregiverWebProfileController;
use App\Http\Controllers\CaregiverDocumentController;
use App\Http\Controllers\PenggunaWebProfileController;
use App\Http\Controllers\AdminChatWebController;
use App\Http\Controllers\PatientDataController;
use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ServiceOptionController;
use App\Http\Controllers\Admin\CaregiverServicePriceController;
use App\Http\Controllers\Admin\AdminMenuController;
use App\Http\Controllers\Admin\AdminMenuAccessController;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Controllers\Admin\WilayahSyncController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\WilayahController;
use App\Http\Controllers\Admin\RatingCategoryController;
use App\Http\Controllers\Admin\RatingWebController;
use App\Http\Controllers\Admin\KeahlianController;
use App\Http\Controllers\Admin\CaregiverScheduleController;
use App\Http\Controllers\Admin\CaregiverServiceRekapController;
use App\Http\Controllers\Caregiver\CaregiverServiceController;
use App\Http\Controllers\Caregiver\CaregiverScheduleController as CaregiverScheduleWebController;

use App\Models\Kabupaten;

Route::get('debug-timezone', function () {
    return [
        'app_timezone' => config('app.timezone'),
        'now' => now()->toDateTimeString(),
        'now_utc' => now('UTC')->toDateTimeString(),
        'now_jakarta' => now('Asia/Jakarta')->toDateTimeString(),
    ];
});

Route::post('/api/login', [AuthController::class, 'login']);
Route::post('/api/logout', [AuthController::class, 'logout']);
Route::get('/api/me', [AuthController::class, 'me'])->middleware('auth');
Route::get('/api/menus', [MenuController::class, 'index']);

Route::get('/test-token', function () {
    $service = new \App\Services\SatuSehatService();
    try {
        $token = $service->getAccessToken();
        return response()->json(['token' => $token]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()]);
    }
});

Route::prefix('admin')->middleware(['auth', 'session.timeout', 'check.status'])->group(function () {
    Route::get('me', [PenggunaWebProfileController::class, 'showMe'])->middleware('auth');

    Route::prefix('wilayah')->group(function () {
        Route::get('/provinsi', [SatuSehatController::class, 'provinsi']);
        Route::get('/kabupaten/{kodeProvinsi}', [SatuSehatController::class, 'kabupaten']);
        Route::get('/kecamatan/{kodeKabupaten}', [SatuSehatController::class, 'kecamatan']);
        Route::get('/kelurahan/{kodeKecamatan}', [SatuSehatController::class, 'kelurahan']);
        // Route::get('/fasyankes', [SatuSehatController::class, 'fasyankes']);
    });

    // Wilayah Sync
    Route::post('/wilayah/sync', [WilayahSyncController::class, 'sync']);
    Route::get('/wilayah/sync/status', [WilayahSyncController::class, 'status']);
    Route::get('/wilayah/kabupatens', function () {
        return response()->json([
            'success' => true,
            'message' => 'Daftar kabupaten berhasil diambil.',
            'data'    => Kabupaten::orderBy('name')
                        ->where('provinsi_code', '35')
                        ->get(['id', 'code', 'name']),
        ]);
    });

    // Wilayah CRUD
    Route::get('/wilayah/{type}',         [WilayahController::class, 'index']);
    Route::post('/wilayah/{type}',        [WilayahController::class, 'store']);
    Route::get('/wilayah/{type}/{id}',    [WilayahController::class, 'show']);
    Route::put('/wilayah/{type}/{id}',    [WilayahController::class, 'update']);
    Route::delete('/wilayah/{type}/{id}', [WilayahController::class, 'destroy']);

    // Admin
    Route::post('/admins',                    [AdminWebProfileController::class, 'store']);
    Route::get('/admins',                     [AdminWebProfileController::class, 'index']);
    Route::get('/admins/{id}',                [AdminWebProfileController::class, 'show']);
    Route::put('/admins/{id}',                [AdminWebProfileController::class, 'update']);
    Route::patch('/admins/{id}',              [AdminWebProfileController::class, 'update']);
    Route::post('/admins/{id}/photo',         [AdminWebProfileController::class, 'updatePhoto']);
    Route::delete('/admins/{id}',             [AdminWebProfileController::class, 'destroy']);
    Route::put('/admins/{id}/password',       [AdminWebProfileController::class, 'updatePassword']);
    Route::patch('/admins/{id}/password',     [AdminWebProfileController::class, 'updatePassword']);
    Route::post('/admins/{id}/reset-password',[AdminWebProfileController::class, 'resetPassword']);

    // Caregiver
    Route::post('/caregivers',                       [CaregiverWebProfileController::class, 'store']);
    Route::get('/caregivers',                        [CaregiverWebProfileController::class, 'index']);
    Route::get('/caregivers/{id}',                   [CaregiverWebProfileController::class, 'showById']);
    Route::put('/caregivers/{id}',                   [CaregiverWebProfileController::class, 'updateById']);
    Route::patch('/caregivers/{id}',                 [CaregiverWebProfileController::class, 'updateById']);
    Route::delete('/caregivers/{id}',                [CaregiverWebProfileController::class, 'destroyById']);
    Route::post('/caregivers/{id}/reset-password',   [CaregiverWebProfileController::class, 'resetPassword']);

    // Keahlian
    Route::get('keahlian',  [KeahlianController::class, 'index']);
    Route::post('keahlian', [KeahlianController::class, 'store']);

    // Documents
    Route::get('/caregivers/{id}/documents',                 [CaregiverDocumentController::class, 'index']);
    Route::post('/caregivers/{id}/documents',                [CaregiverDocumentController::class, 'store']);
    Route::delete('/caregivers/{id}/documents/{documentId}', [CaregiverDocumentController::class, 'destroy']);

    // Harga Khusus per Caregiver
    Route::get('/caregivers/{caregiver}/prices',              [CaregiverServicePriceController::class, 'index']);
    Route::post('/caregivers/{caregiver}/prices',             [CaregiverServicePriceController::class, 'store']);
    Route::put('/caregivers/{caregiver}/prices/{price}',      [CaregiverServicePriceController::class, 'update']);
    Route::delete('/caregivers/{caregiver}/prices/{price}',   [CaregiverServicePriceController::class, 'destroy']);

    // Users
    Route::get('/pengguna',              [PenggunaWebProfileController::class, 'index']);
    Route::post('/pengguna',             [PenggunaWebProfileController::class, 'store']);
    Route::get('/pengguna/{id}',         [PenggunaWebProfileController::class, 'showById']);
    Route::put('/pengguna/{id}',         [PenggunaWebProfileController::class, 'updateById']);
    Route::patch('/pengguna/{id}',       [PenggunaWebProfileController::class, 'updateById']);
    Route::post('/pengguna/{id}/photo',  [PenggunaWebProfileController::class, 'updatePhotoById']);
    Route::delete('/pengguna/{id}',      [PenggunaWebProfileController::class, 'destroyById']);
    Route::post('/pengguna/{id}/reset-password', [PenggunaWebProfileController::class, 'resetPassword']);

    // Pengguna Terhapus
    Route::get('/pengguna-terhapus',                  [PenggunaWebProfileController::class, 'penggunaTerhapus']);
    Route::get('/pengguna-terhapus/{id}',             [PenggunaWebProfileController::class, 'showTrashed']);
    Route::patch('/pengguna-terhapus/{id}/restore',   [PenggunaWebProfileController::class, 'restore']);
    Route::delete('/pengguna-terhapus/{id}/force',    [PenggunaWebProfileController::class, 'forceDelete']);

    // Caregiver Schedules (Admin)
    Route::prefix('caregiver-schedules')->group(function () {
        Route::get('/',                                      [CaregiverScheduleController::class, 'index']);
        Route::get('/recap',                                 [CaregiverScheduleController::class, 'recap']);
        Route::get('/{userId}',                              [CaregiverScheduleController::class, 'show']);
        Route::post('/{userId}',                             [CaregiverScheduleController::class, 'store']);
        Route::put('/{userId}/{scheduleId}',                 [CaregiverScheduleController::class, 'update']);
        Route::delete('/{userId}/{scheduleId}',              [CaregiverScheduleController::class, 'destroy']);
        Route::patch('/{userId}/toggle',                     [CaregiverScheduleController::class, 'toggleCaregiver']);
        Route::patch('/{userId}/days/{day}/toggle',          [CaregiverScheduleController::class, 'toggleDay']);
        Route::patch('/{userId}/shifts/{scheduleId}/toggle', [CaregiverScheduleController::class, 'toggleShift']);
    });

    // Caregiver Schedules (Caregiver)
    Route::prefix('caregiver')->middleware(['auth', 'session.timeout', 'check.status'])->group(function () {
        Route::prefix('schedules')->group(function () {
            Route::get('/',                      [CaregiverScheduleWebController::class, 'index']);
            Route::post('/',                     [CaregiverScheduleWebController::class, 'store']);
            Route::put('/{scheduleId}',          [CaregiverScheduleWebController::class, 'update']);
            Route::delete('/{scheduleId}',       [CaregiverScheduleWebController::class, 'destroy']);
            Route::patch('/{scheduleId}/toggle', [CaregiverScheduleWebController::class, 'toggleShift']);
            Route::patch('/days/{day}/toggle',   [CaregiverScheduleWebController::class, 'toggleDay']);
        });
    });

    // Alamat per user
    Route::get('/users/search',          [AdminUserController::class, 'search']);
    Route::get('/users/{id}',            [AdminUserController::class, 'show']);
    Route::get('/users/{id}/addresses',  [AdminAddressController::class, 'index']);
    Route::post('/users/{id}/addresses', [AdminAddressController::class, 'store']);

    // CRUD Alamat
    Route::get('/addresses/{address}',    [AdminAddressController::class, 'show']);
    Route::put('/addresses/{address}',    [AdminAddressController::class, 'update']);
    Route::patch('/addresses/{address}',  [AdminAddressController::class, 'update']);
    Route::delete('/addresses/{address}', [AdminAddressController::class, 'destroy']);

    // Patient data per user
    Route::get('/users/{id}/patient-data',  [AdminPatientDataController::class, 'index']);
    Route::post('/users/{id}/patient-data', [AdminPatientDataController::class, 'store']);

    // CRUD Patient Data
    Route::get('/patient-data/relationships',          [AdminUserController::class, 'patientRelationships']);
    Route::get('/patient-data',                        [AdminPatientDataController::class, 'indexAll']);
    Route::get('/patient-data/{patientData}',          [AdminPatientDataController::class, 'show']);
    Route::put('/patient-data/{patientData}',          [AdminPatientDataController::class, 'update']);
    Route::patch('/patient-data/{patientData}',        [AdminPatientDataController::class, 'update']);
    Route::delete('/patient-data/{patientData}',       [AdminPatientDataController::class, 'destroy']);
    Route::patch('/patient-data/{patientData}/activate',   [AdminPatientDataController::class, 'activate']);
    Route::patch('/patient-data/{patientData}/deactivate', [AdminPatientDataController::class, 'deactivate']);

    // Services — statis dulu, dinamis belakangan
    Route::get('/layanan',  [ServiceController::class, 'index']);
    Route::post('/layanan', [ServiceController::class, 'store']);

    Route::prefix('layanan')->group(function () {
        Route::get('/rekap-caregiver',                                       [CaregiverServiceRekapController::class, 'rekapCaregiver']);
        Route::get('/rekap-caregiver/{id}',                                  [CaregiverServiceRekapController::class, 'rekapCaregiverDetail']);
        Route::put('/rekap-caregiver/{id}/{serviceId}',                      [CaregiverServiceRekapController::class, 'updateCaregiverService']);
        Route::get('/rekap-caregiver/{id}/{serviceId}',                      [CaregiverServiceRekapController::class, 'rekapCaregiverServiceEdit']);
        Route::get('/rekap-layanan',                                         [CaregiverServiceRekapController::class, 'rekapLayanan']);
        Route::get('/rekap-layanan/{id}',                                    [CaregiverServiceRekapController::class, 'rekapLayananDetail']);
        Route::get('/rekap-layanan/{serviceId}/caregiver/{caregiverId}',     [CaregiverServiceRekapController::class, 'rekapLayananDetailPaket']);
        Route::get('/rekap-layanan/{serviceId}/caregiver/{caregiverId}/edit', [CaregiverServiceRekapController::class, 'rekapLayananCaregiverEdit']);
        Route::put('/rekap-layanan/{serviceId}/caregiver/{caregiverId}/edit', [CaregiverServiceRekapController::class, 'updateLayananCaregiver']);
        Route::get('/rekap-layanan/{serviceId}/caregiver/{caregiverId}/edit/{optionId}', [CaregiverServiceRekapController::class, 'rekapLayananOptionEdit']);
        Route::put('/rekap-layanan/{serviceId}/caregiver/{caregiverId}/edit/{optionId}', [CaregiverServiceRekapController::class, 'updateLayananOption']);
    });

    Route::get('/layanan/{service}',                   [ServiceController::class, 'show']);
    Route::put('/layanan/{service}',                   [ServiceController::class, 'update']);
    Route::delete('/layanan/{service}',                [ServiceController::class, 'destroy']);
    Route::get('/layanan/{service}/options',           [ServiceOptionController::class, 'index']);
    Route::post('/layanan/{service}/options',          [ServiceOptionController::class, 'store']);
    Route::get('/layanan/{service}/options/{option}',  [ServiceOptionController::class, 'show']);
    Route::put('/layanan/{service}/options/{option}',  [ServiceOptionController::class, 'update']);
    Route::delete('/layanan/{service}/options/{option}',[ServiceOptionController::class, 'destroy']);

    // Regions
    Route::get('/regions',         [RegionController::class, 'index']);
    Route::post('/regions',        [RegionController::class, 'store']);
    Route::get('/regions/{id}',    [RegionController::class, 'show']);
    Route::put('/regions/{id}',    [RegionController::class, 'update']);
    Route::delete('/regions/{id}', [RegionController::class, 'destroy']);

    // Menu
    Route::prefix('menu')->group(function () {
        Route::get('/roles',                          [AdminMenuController::class, 'getRoles']);
        Route::get('/groups',                         [AdminMenuController::class, 'indexGroup']);
        Route::post('/groups',                        [AdminMenuController::class, 'storeGroup']);
        Route::put('/groups/{group}',                 [AdminMenuController::class, 'updateGroup']);
        Route::delete('/groups/{group}',              [AdminMenuController::class, 'destroyGroup']);
        Route::get('/groups/{group}/items',           [AdminMenuController::class, 'indexItem']);
        Route::post('/groups/{group}/items',          [AdminMenuController::class, 'storeItem']);
        Route::put('/groups/{group}/items/{item}',    [AdminMenuController::class, 'updateItem']);
        Route::delete('/groups/{group}/items/{item}', [AdminMenuController::class, 'destroyItem']);
    });

    // Hak Akses Menu per Role
    Route::prefix('hak-akses')->group(function () {
        Route::get('/roles',                 [AdminMenuAccessController::class, 'getRoles']);
        Route::get('/roles/{role}',          [AdminMenuAccessController::class, 'show']);
        Route::post('/roles/{role}',         [AdminMenuAccessController::class, 'update']);
        Route::delete('/roles/{role}/reset', [AdminMenuAccessController::class, 'reset']);
    });

    // Role Management
    Route::prefix('roles')->group(function () {
        Route::get('/',             [AdminRoleController::class, 'index']);
        Route::post('/',            [AdminRoleController::class, 'store']);
        Route::get('/users/search', [AdminRoleController::class, 'searchUsers']);
        Route::post('/assign',      [AdminRoleController::class, 'assignRole']);
        Route::get('/{role}',       [AdminRoleController::class, 'show']);
        Route::put('/{role}',       [AdminRoleController::class, 'update']);
        Route::delete('/{role}',    [AdminRoleController::class, 'destroy']);
        Route::get('/{role}/users', [AdminRoleController::class, 'users']);
    });

    // Admin restore chat
    Route::post('/chat/conversations/{id}/restore', [AdminChatWebController::class, 'restore']);

    // Master Shift
    Route::prefix('shifts')->group(function () {
        Route::get('/',        [ShiftController::class, 'index']);
        Route::post('/',       [ShiftController::class, 'store']);
        Route::get('/{id}',    [ShiftController::class, 'showById']);
        Route::put('/{id}',    [ShiftController::class, 'updateById']);
        Route::delete('/{id}', [ShiftController::class, 'destroyById']);
    });

    // User Shift
    Route::prefix('user-shifts')->group(function () {
        Route::get('/',        [ShiftController::class, 'userShiftIndex']);
        Route::post('/',       [ShiftController::class, 'userShiftStore']);
        Route::get('/{id}',    [ShiftController::class, 'userShiftShow']);
        Route::put('/{id}',    [ShiftController::class, 'userShiftUpdate']);
        Route::delete('/{id}', [ShiftController::class, 'userShiftDestroy']);
    });

    // Rating Category
    Route::prefix('rating-category')->group(function () {
        Route::get('/',        [RatingCategoryController::class, 'index']);
        Route::post('/',       [RatingCategoryController::class, 'store']);
        Route::get('/{id}',    [RatingCategoryController::class, 'show']);
        Route::put('/{id}',    [RatingCategoryController::class, 'update']);
        Route::delete('/{id}', [RatingCategoryController::class, 'destroy']);
    });

    // Ratings
    Route::prefix('ratings')->group(function () {
        Route::get('/',        [RatingWebController::class, 'index']);
        Route::get('/{id}',    [RatingWebController::class, 'show']);
        Route::delete('/{id}', [RatingWebController::class, 'destroy']);
    });

    // API Keys
    Route::prefix('api-keys')->group(function () {
        Route::get('/',                     [ApiKeyController::class, 'index']);
        Route::get('/{apiKey}',             [ApiKeyController::class, 'show']);
        Route::post('/',                    [ApiKeyController::class, 'store']);
        Route::post('/{apiKey}/revoke',     [ApiKeyController::class, 'revoke']);
        Route::post('/{apiKey}/regenerate', [ApiKeyController::class, 'regenerate']);
        Route::patch('/{apiKey}/toggle',    [ApiKeyController::class, 'toggle']);
        Route::delete('/{apiKey}',          [ApiKeyController::class, 'destroy']);
    });

    // Helper
    Route::get('assignable-users', [ShiftController::class, 'getAssignableUsers']);
});

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');