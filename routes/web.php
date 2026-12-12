<?php

use App\Http\Controllers\LaporanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;
Route::get('/', [LaporanController::class, 'home'])->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('beranda');
Route::middleware(['guest', \App\Http\Middleware\HandleInertiaRequests::class])->group(function () {
    Route::get('/masuk', [AuthController::class, 'login'])->name('login');
    Route::post('/masuk', [AuthController::class, 'authenticate'])->name('login.store');
    Route::get('/daftar', [AuthController::class, 'register'])->name('register');
    Route::post('/daftar', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/pengaturan', [SettingsController::class, 'edit'])->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('settings.edit');
    Route::patch('/pengaturan/profil', [SettingsController::class, 'updateProfile'])->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('settings.profile');
    Route::patch('/pengaturan/bahasa', [SettingsController::class, 'updateLanguage'])->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('settings.language');
    Route::get('/pengaturan/avatar', [SettingsController::class, 'avatar'])->name('settings.avatar');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/admin', [LaporanController::class, 'admin'])->middleware(['can:access-admin', \App\Http\Middleware\HandleInertiaRequests::class])->name('admin.dashboard');
    Route::get('/laporan', [LaporanController::class, 'index'])
        ->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('laporan.index');
    Route::get('/laporan/buat', [LaporanController::class, 'create'])->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('laporan.create');
    Route::post('/laporan', [LaporanController::class, 'store'])->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('laporan.store');
    Route::get('/laporan/{laporan}', [LaporanController::class, 'show'])
        ->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('laporan.show');
    Route::get('/laporan/{laporan}/foto', [LaporanController::class, 'photo'])->name('laporan.photo');
    Route::get('/laporan/{laporan}/edit', [LaporanController::class, 'edit'])->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('laporan.edit');
    Route::put('/laporan/{laporan}', [LaporanController::class, 'update'])->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('laporan.update');
    Route::delete('/laporan/{laporan}', [LaporanController::class, 'destroy'])
        ->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('laporan.destroy');
    Route::patch('/laporan/{laporan}/status', [LaporanController::class, 'updateStatus'])
        ->middleware(\App\Http\Middleware\HandleInertiaRequests::class)->name('laporan.update-status');
});
