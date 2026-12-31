# Panduan Hosting Giant Hope Coffee (cPanel / shared hosting)

Hosting yang dipakai harus punya **PHP 8.2 atau lebih baru** dan MySQL/MariaDB, plus ekstensi `intl`, `gd`, `zip`, `pdo_mysql`, `mbstring` dan `fileinfo`.
Untuk masa uji coba gratis, InfinityFree cukup. Untuk dipakai sungguhan, pindah ke hosting lokal murah (sekitar Rp10–20 rb/bulan).

## 1. Siapkan di komputer
Jalankan perintah ini di folder proyek, dengan database MySQL lokal sudah dibuat:

```
composer install --no-dev --optimize-autoloader
php artisan migrate --seed
php artisan storage:link
```

Setelah itu, ekspor database dari phpMyAdmin lokal (tab **Export** → SQL).
Seeder menulis password acak setiap akun ke `AKUN-LOGIN.txt`. File ini tetap di komputer dan **jangan diupload**.

## 2. Buat database di hosting
Buka cPanel → **MySQL Databases**. Buat database dan user, lalu beri user itu **All Privileges** ke database tersebut.
Setelah itu buka **phpMyAdmin**, pilih database tadi, masuk ke tab **Import**, lalu pilih file SQL hasil ekspor.

## 3. Upload aplikasi
Zip seluruh folder proyek **kecuali** `node_modules`, `tests`, `AKUN-LOGIN.txt` dan `.git`.
Upload zip ke `public_html` lewat File Manager, lalu Extract.
Kalau hosting mengizinkan mengubah *document root*, arahkan ke folder `public`.
Kalau tidak bisa, pindahkan isi folder `public` ke `public_html`, lalu sesuaikan path di `index.php`.

## 4. Isi file `.env`
```
APP_NAME="Giant Hope Coffee"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domainkamu.com
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database
```

## 5. Alamat halaman
| Siapa | Alamat |
|---|---|
| Pengunjung | `/`, lalu **Pesan online** di `/pesan` |
| Semua akun login | `/login` (otomatis diarahkan sesuai peran) |
| Owner | `/admin` |
| Karyawan | `/staff` |

Setelah online, ganti password lewat Owner → Pengguna.

## Memperbarui situs yang sudah online
Upload file yang berubah dengan struktur folder yang sama. Untuk pembaruan tampilan, itu meliputi `public/css`, `public/js/effects.js`, `public/.htaccess`, `resources/views` dan `app`.
Setelah upload, hapus isi `storage/framework/views` supaya tampilan lama tidak tersimpan.
Jangan jalankan ulang seeder di situs yang sudah dipakai, karena password akun awal akan diganti.

## Opsional
**QRIS (Midtrans):** isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` di `.env`.
Untuk menerima uang asli, set juga `MIDTRANS_IS_PRODUCTION=true`.
Di dashboard Midtrans, isi *Payment Notification URL* dengan `https://domainkamu.com/webhook/midtrans`.
Selama key kosong, pelanggan hanya bisa bayar tunai di kasir.

**Cron (jika tersedia):** `* * * * * php /path/artisan schedule:run`.
Tanpa cron, pesanan kedaluwarsa tetap dibatalkan otomatis saat ada orang membuka web.

## Kalau ada masalah
- **Error 500:** cek versi PHP dan isi `.env`. Pastikan `storage` dan `bootstrap/cache` bisa ditulis (775). Lihat detailnya di `storage/logs/laravel.log`.
- **Foto menu tidak muncul:** jalankan `php artisan storage:link`, atau buat symlink `public/storage` ke `storage/app/public`.
- **Halaman 404 selain beranda:** `.htaccess` belum ikut terupload.
