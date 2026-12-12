<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// API tanpa sesi/CSRF: otentikasi memakai signature serta verifikasi server ke Midtrans.
Route::post('/payments/midtrans/notification', [PaymentController::class, 'notification'])
    ->middleware('throttle:120,1')->name('payments.notification');
