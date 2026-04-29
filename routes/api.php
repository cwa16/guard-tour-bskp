<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PatrolController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route untuk Login (Tidak perlu token)
Route::post('/login', [AuthController::class, 'login']);

// Route yang dilindungi oleh Sanctum (Wajib bawa token)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/checkpoints', [PatrolController::class, 'getCheckpoints']);
    Route::post('/patrols', [PatrolController::class, 'storeLog']);

    // Route untuk mengambil data user yang sedang login
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
