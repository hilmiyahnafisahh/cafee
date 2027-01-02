<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Livewire\MyOrders;
use App\Livewire\OrderDetail;
use App\Livewire\Shop;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Satu pintu login untuk semua role; diarahkan sesuai role setelah masuk.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Menu & keranjang bisa dilihat tanpa login; checkout wajib login.
Route::get('/pesan', Shop::class)->name('shop');

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/pesanan', MyOrders::class)->name('orders.index');
    Route::get('/pesanan/{order:code}', OrderDetail::class)->name('orders.show');
});

Route::post('/webhook/midtrans', [PaymentController::class, 'webhook'])->middleware('throttle:120,1')->name('webhook.midtrans');

Route::get('/nota/{purchaseRequest}', ReceiptController::class)->middleware('auth')->name('receipts.show');
Route::get('/admin/laporan/pdf', [ReportController::class, 'pdf'])->middleware(['auth', 'role:owner'])->name('reports.pdf');
