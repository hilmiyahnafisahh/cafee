<?php

use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanPenjualanController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PembayaranEmailController;
use App\Http\Controllers\PembayaranPdfController;
use App\Http\Controllers\PembelianPdfController;
use App\Http\Controllers\PengirimanEmailController;
use Illuminate\Support\Facades\Route;

// ============================================================
// Halaman Awal
// ============================================================

Route::view('/', 'welcome');

// ============================================================
// Pelanggan Panel
// ============================================================

Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.home');
Route::get('/pelanggan/login', [PelangganController::class, 'showLogin'])->name('pelanggan.login');
Route::post('/pelanggan/login', [PelangganController::class, 'login'])->middleware('throttle:10,1')->name('pelanggan.login.post');
Route::get('/pelanggan/register', [PelangganController::class, 'register'])->name('pelanggan.register');
Route::post('/pelanggan/register', [PelangganController::class, 'register'])->middleware('throttle:10,1')->name('pelanggan.register.post');
Route::post('/pelanggan/logout', [PelangganController::class, 'logout'])->name('pelanggan.logout');

Route::middleware('pelanggan.session')->group(function () {
    Route::get('/pelanggan/dashboard', [PelangganController::class, 'dashboard'])->name('pelanggan.dashboard');
    Route::post('/pelanggan/keranjang/tambah', [PelangganController::class, 'addToCart'])->name('pelanggan.keranjang.tambah');
    Route::get('/pelanggan/menu/{id}', [PelangganController::class, 'showMenu'])->name('pelanggan.menu.show');
    Route::get('/pelanggan/keranjang', [PelangganController::class, 'cart'])->name('pelanggan.keranjang');
    Route::post('/pelanggan/keranjang/update', [PelangganController::class, 'updateCart'])->name('pelanggan.keranjang.update');
    Route::post('/pelanggan/keranjang/remove', [PelangganController::class, 'removeCartItem'])->name('pelanggan.keranjang.remove');
    Route::get('/pelanggan/checkout', fn () => redirect()->route('pelanggan.keranjang'))->name('pelanggan.checkout');
    Route::post('/pelanggan/checkout', [PelangganController::class, 'checkout'])->name('pelanggan.checkout.post');
    Route::get('/pelanggan/checkout/qris/success', [PelangganController::class, 'checkoutQrisSuccess'])->name('pelanggan.checkout.qris.success');
    Route::get('/pelanggan/bayar-qris/{id}', [PelangganController::class, 'bayarQris'])->name('pelanggan.bayar.qris');
    Route::get('/pelanggan/bayar-transfer/{id}', [PelangganController::class, 'bayarTransfer'])->name('pelanggan.bayar.transfer');
    Route::get('/pelanggan/cek-status/{id}', [PelangganController::class, 'cekStatusPembayaran'])->name('pelanggan.cek.status');
    Route::get('/pelanggan/pesanan', [PelangganController::class, 'pesanan'])->name('pelanggan.pesanan');
    Route::get('/pelanggan/riwayat', [PelangganController::class, 'riwayat'])->name('pelanggan.riwayat');
});

// ============================================================
// Kasir Panel
// ============================================================

Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.home');
Route::get('/kasir/login', [KasirController::class, 'showLogin'])->name('kasir.login');
Route::post('/kasir/login', [KasirController::class, 'login'])->middleware('throttle:10,1')->name('kasir.login.post');
Route::post('/kasir/logout', [KasirController::class, 'logout'])->name('kasir.logout');

Route::middleware('kasir.session')->group(function () {
    Route::get('/kasir/dashboard', [KasirController::class, 'dashboard'])->name('kasir.dashboard');
    Route::get('/kasir/pesanan', [KasirController::class, 'pesanan'])->name('kasir.pesanan');
    Route::post('/kasir/pesanan/{id}/selesaikan', [KasirController::class, 'selesaikanPesanan'])->name('kasir.pesanan.selesaikan');
    Route::get('/kasir/pembayaran', [KasirController::class, 'pembayaran'])->name('kasir.pembayaran');
    Route::post('/kasir/pembayaran/{id}/bayar', [KasirController::class, 'bayarPembayaran'])->name('kasir.pembayaran.bayar');
    Route::get('/kasir/stok-menu', [KasirController::class, 'stokMenu'])->name('kasir.stok_menu');
    Route::get('/kasir/laporan-penjualan', [LaporanPenjualanController::class, 'index'])->name('kasir.laporan_penjualan');
    Route::get('/kasir/laporan-penjualan/pdf', [LaporanPenjualanController::class, 'pdf'])->name('kasir.laporan_penjualan.pdf');
});

// ============================================================
// Khusus Admin (harus login di /admin)
// ============================================================

Route::middleware(['auth', 'admin'])->group(function () {
    // Midtrans
    Route::get('/bayar-beban/{id}', [MidtransController::class, 'bayar'])->name('beban.bayar');
    Route::get('/bayar-pemesanan/{id}', [MidtransController::class, 'bayarPemesanan'])->name('pembayaran.midtrans');
    Route::get('/bayar-penggajian/{id}', [MidtransController::class, 'bayarPenggajian'])->name('penggajian.midtrans');
    Route::post('/midtrans/penggajian/success/{id}', [MidtransController::class, 'successPenggajian'])->name('penggajian.midtrans.success');

    // Pembayaran & invoice
    Route::get('/admin/pembayaran/{id}/create', [PembayaranController::class, 'show'])->name('pembayaran.show');
    Route::post('/admin/pembayaran/{id}', [PembayaranController::class, 'store'])->name('pembayaran.store');
    Route::get('/admin/pembayaran/{id}/send-invoice', [PembayaranEmailController::class, 'show'])->name('pembayaran.send_invoice.form');
    Route::post('/admin/pembayaran/{id}/send-invoice', [PembayaranEmailController::class, 'send'])->name('pembayaran.send_invoice');
    Route::get('/admin/pembayaran/{id}/invoice', [PembayaranPdfController::class, 'download'])->name('pembayaran.invoice');

    // Pengiriman email
    Route::get('/proses_pengiriman_email_pembayaran', [PengirimanEmailController::class, 'kirimSemua'])->name('pengiriman-email.proses');
    Route::get('/pengiriman-email/kirim/{id}', [PengirimanEmailController::class, 'kirim'])->name('pengiriman-email.kirim');
    Route::delete('/pengiriman-email/{id}', [PengirimanEmailController::class, 'destroy'])->name('pengiriman-email.destroy');

    // PDF & laporan
    Route::get('/pembelian/pdf', [PembelianPdfController::class, 'pembelian'])->name('pembelian.pdf');
    Route::get('/laporan/laba-rugi', [LaporanController::class, 'labaRugi'])->name('laporan.laba-rugi');
    Route::get('/laporan/laba-rugi/pdf', [LaporanController::class, 'pdf'])->name('laporan.laba-rugi.pdf');
    Route::get('/laporan/jurnal-umum/pdf', [LaporanController::class, 'jurnalPdf'])->name('laporan.jurnal-umum.pdf');
    Route::get('/laporan/buku-besar/pdf', [LaporanController::class, 'bukuBesarPdf'])->name('laporan.buku-besar.pdf');
    Route::get('/laporan/penjualan/pdf', [LaporanController::class, 'penjualanPdf'])->name('laporan.penjualan.pdf');
});
