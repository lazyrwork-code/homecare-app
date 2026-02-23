<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;


Route::post('/api/login', [AuthController::class, 'login']);
Route::post('/api/logout', [AuthController::class, 'logout']);
Route::get('/api/me', [AuthController::class, 'me'])->middleware('auth');

Route::get('/api/menus', [MenuController::class, 'index']);

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');