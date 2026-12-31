# Kopi Senja - Web Penjualan Cafe

Web untuk pelanggan, kasir, dan pemilik cafe: pesan dan bayar, stok yang berkurang sesuai resep, dan laporan laba per periode.

## Teknologi

PHP 8.2, Laravel 12, Filament 3.3, MySQL, Midtrans, DomPDF

## Halaman

| Untuk | Alamat |
|---|---|
| Pelanggan | `/pelanggan/login` |
| Kasir | `/kasir/login` |
| Admin | `/admin` |

## Menjalankan di komputer

Butuh PHP 8.2+, Composer, Node.js, dan MySQL.

1. Salin `.env.example` menjadi `.env`.
2. Ubah `APP_ENV=local` dan `APP_URL=http://localhost:8000`, lalu isi data database.
3. Jalankan:

```bash
composer run setup
php artisan serve
```

Tanpa key Midtrans, pembayaran hanya tunai.

