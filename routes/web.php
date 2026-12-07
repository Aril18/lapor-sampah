<?php

use App\Http\Controllers\LaporanController;
use Illuminate\Support\Facades\Route;
Route::view('/laporan/buat', 'laporan.buat')->name('laporan.create');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
Route::post('/laporan', [LaporanController::class, 'store'])->name('laporan.store');
Route::patch('/laporan/{laporan}/status', [LaporanController::class, 'updateStatus'])
    ->name('laporan.update-status');