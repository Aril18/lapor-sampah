<?php

use App\Http\Controllers\LaporanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;
// Semua halaman menggunakan React; middleware Inertia dipasang pada grup web.
Route::get('/', [LaporanController::class, 'home'])->name('beranda');
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'login'])->name('login');
    Route::post('/masuk', [AuthController::class, 'authenticate'])->name('login.store');
    Route::get('/daftar', [AuthController::class, 'register'])->name('register');
    Route::post('/daftar', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/petugas', [\App\Http\Controllers\WorkerController::class, 'index'])->name('worker.index');
    Route::get('/petugas/tugas/{pickup}', [\App\Http\Controllers\WorkerController::class, 'show'])->name('worker.show');
    Route::get('/petugas/tugas/{pickup}/foto', [\App\Http\Controllers\WorkerController::class, 'photo'])->name('worker.photo');
    Route::get('/petugas/tugas/{pickup}/bukti', \App\Http\Controllers\PickupCompletionPhotoController::class)->name('worker.completion-photo');
    Route::patch('/petugas/tugas/{pickup}/proses', [\App\Http\Controllers\PickupScheduleController::class, 'progress'])->name('worker.progress');
    Route::get('/notifikasi', [\App\Http\Controllers\NoticeController::class, 'index'])->name('notices.index');
    Route::patch('/notifikasi/baca-semua', [\App\Http\Controllers\NoticeController::class, 'readAll'])->name('notices.read-all');
    Route::patch('/notifikasi/{notice}/baca', [\App\Http\Controllers\NoticeController::class, 'read'])->name('notices.read');
    Route::get('/admin/tarif', [\App\Http\Controllers\TariffController::class, 'edit'])->name('tariffs.edit');
    Route::patch('/admin/tarif', [\App\Http\Controllers\TariffController::class, 'update'])->name('tariffs.update');
    Route::get('/admin/petugas', [\App\Http\Controllers\CollectionStaffController::class, 'index'])->name('staff.index');
    Route::post('/admin/petugas', [\App\Http\Controllers\CollectionStaffController::class, 'store'])->name('staff.store');
    Route::patch('/admin/petugas/{staff}', [\App\Http\Controllers\CollectionStaffController::class, 'update'])->name('staff.update');
    Route::post('/admin/petugas/{staff}/akun', [\App\Http\Controllers\CollectionStaffController::class, 'account'])->name('staff.account');
    Route::post('/penjemputan/{pickup}/jadwal', [\App\Http\Controllers\PickupScheduleController::class, 'schedule'])->name('pickups.schedule');
    Route::patch('/penjemputan/{pickup}/proses', [\App\Http\Controllers\PickupScheduleController::class, 'progress'])->name('pickups.progress');
    Route::get('/penjemputan', [\App\Http\Controllers\PickupController::class, 'index'])->name('pickups.index');
    Route::get('/penjemputan/buat', [\App\Http\Controllers\PickupController::class, 'create'])->name('pickups.create');
    Route::post('/penjemputan', [\App\Http\Controllers\PickupController::class, 'store'])->middleware('throttle:10,1')->name('pickups.store');
    Route::get('/penjemputan/{pickup}', [\App\Http\Controllers\PickupController::class, 'show'])->name('pickups.show');
    Route::get('/penjemputan/{pickup}/foto', [\App\Http\Controllers\PickupController::class, 'photo'])->name('pickups.photo');
    Route::get('/penjemputan/{pickup}/bukti', \App\Http\Controllers\PickupCompletionPhotoController::class)->name('pickups.completion-photo');
    Route::post('/penjemputan/{pickup}/penawaran', [\App\Http\Controllers\PickupWorkflowController::class, 'quote'])->name('pickups.quote');
    Route::post('/penjemputan/{pickup}/persetujuan', [\App\Http\Controllers\PickupWorkflowController::class, 'decide'])->name('pickups.decide');
    Route::patch('/penjemputan/{pickup}/batal', [\App\Http\Controllers\PickupWorkflowController::class, 'cancel'])->name('pickups.cancel');
    Route::get('/tagihan', [TagihanController::class, 'index'])->name('billing.index');
    Route::get('/tagihan/buat', [TagihanController::class, 'create'])->name('billing.create');
    Route::get('/tagihan/ekspor', [TagihanController::class, 'export'])->name('billing.export');
    Route::post('/tagihan', [TagihanController::class, 'store'])->name('billing.store');
    Route::get('/tagihan/{tagihan}', [TagihanController::class, 'show'])->name('billing.show');
    Route::get('/tagihan/{tagihan}/bukti', [TagihanController::class, 'receipt'])->name('billing.receipt');
    Route::patch('/tagihan/{tagihan}/batal', [TagihanController::class, 'cancel'])->name('billing.cancel');
    Route::post('/tagihan/{tagihan}/bayar', [PaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('billing.pay');
    Route::post('/tagihan/{tagihan}/cek-pembayaran', [PaymentController::class, 'sync'])->middleware('throttle:20,1')->name('billing.sync');
    Route::get('/pengaturan', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/pengaturan/profil', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::patch('/pengaturan/bahasa', [SettingsController::class, 'updateLanguage'])->name('settings.language');
    Route::get('/pengaturan/avatar', [SettingsController::class, 'avatar'])->name('settings.avatar');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/admin', [LaporanController::class, 'admin'])->middleware('can:access-admin')->name('admin.dashboard');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/buat', [LaporanController::class, 'create'])->name('laporan.create');
    Route::post('/laporan', [LaporanController::class, 'store'])->name('laporan.store');
    Route::get('/laporan/{laporan}', [LaporanController::class, 'show'])->name('laporan.show');
    Route::get('/laporan/{laporan}/foto', [LaporanController::class, 'photo'])->name('laporan.photo');
    Route::get('/laporan/{laporan}/edit', [LaporanController::class, 'edit'])->name('laporan.edit');
    Route::put('/laporan/{laporan}', [LaporanController::class, 'update'])->name('laporan.update');
    Route::delete('/laporan/{laporan}', [LaporanController::class, 'destroy'])->name('laporan.destroy');
    Route::patch('/laporan/{laporan}/status', [LaporanController::class, 'updateStatus'])->name('laporan.update-status');
});
