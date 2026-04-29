<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CheckpointController;
use App\Http\Controllers\PatrolController;
use App\Http\Controllers\UserController;

Route::get('/', function () {
    return redirect()->route('login'); // Biar kalau buka web langsung ke halaman login
});

// Ubah Route Dashboard di sini
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/checkpoints/print-qr', [CheckpointController::class, 'printQr'])->name('checkpoints.print-qr');
    Route::resource('checkpoints', CheckpointController::class);
    Route::get('/patrol/{id}', [PatrolController::class, 'show'])->name('patrol.show');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
});

require __DIR__ . '/auth.php';
