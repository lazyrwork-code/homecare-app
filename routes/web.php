<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\SatuSehatController;


Route::post('/api/login', [AuthController::class, 'login']);
Route::post('/api/logout', [AuthController::class, 'logout']);
Route::get('/api/me', [AuthController::class, 'me'])->middleware('auth');
Route::get('/api/menus', [MenuController::class, 'index']);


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

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');