<?php

use App\Http\Controllers\MidtransController;
use Illuminate\Support\Facades\Route;

// Webhook Midtrans (diverifikasi dengan signature_key)
Route::post('/midtrans/callback', [MidtransController::class, 'callback']);

// Cek status pembayaran (dipakai halaman bayar)
Route::get('/pembayaran/{id}/status', [MidtransController::class, 'checkStatus'])->middleware('throttle:60,1');
