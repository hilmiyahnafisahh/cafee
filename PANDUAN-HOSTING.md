# Panduan Hosting Kopi Senja (cPanel / shared hosting)

Syarat hosting: **PHP 8.2 atau lebih baru**, MySQL/MariaDB, ekstensi `intl`, `gd`, `zip`, `pdo_mysql`, `mbstring`, `fileinfo`.

## 1. Buat database
cPanel → **MySQL Databases**: buat database, buat user, lalu beri user **All Privileges** ke database itu. Catat nama database, user, dan password.

## 2. Impor data
cPanel → **phpMyAdmin** → pilih database tadi → tab **Import** → pilih `hosting/database.sql` → **Go**.

## 3. Upload aplikasi
cPanel → **File Manager** → masuk ke `public_html` → upload `hosting/kopi-senja.zip` → **Extract**.
Isi zip harus langsung berada di `public_html` (ada `app`, `public`, `vendor`, `.htaccess`, `.env`).
Aktifkan **Settings → Show Hidden Files** agar `.env` terlihat.

Kalau hosting mengizinkan mengubah *document root* domain, arahkan ke folder `public`.

## 4. Isi file `.env`
Ubah baris ini saja:

```
APP_URL=https://domainkamu.com
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database
```

Jangan ubah `APP_KEY`, dan biarkan `APP_DEBUG=false`.

## 5. Set versi PHP dan SSL
cPanel → **Select PHP Version** → 8.2 atau lebih baru. Aktifkan SSL (AutoSSL / Let's Encrypt).

## 6. Selesai
| Halaman | Alamat |
|---|---|
| Halaman depan | `https://domainkamu.com` |
| Pelanggan | `/pelanggan/login` |
| Kasir | `/kasir/login` |
| Admin | `/admin` |

Akun admin dan kasir ada di `AKUN-LOGIN.txt` (di komputermu, **jangan diupload**). Ganti password lewat Admin → Karyawan setelah online.

## Opsional

**QRIS (Midtrans)** — isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` di `.env`. Untuk uang asli set `MIDTRANS_IS_PRODUCTION=true`.
Di dashboard Midtrans, isi *Payment Notification URL*: `https://domainkamu.com/api/midtrans/callback`.
Selama key kosong, pelanggan hanya bisa bayar tunai.

**Email invoice** — ganti `MAIL_MAILER=smtp` lalu isi `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` dari akun email hosting.

**Analisis AI** — isi `GEMINI_API_KEY`.

## Kalau ada masalah
- **Error 500**: cek versi PHP, isi `.env`, dan pastikan folder `storage` serta `bootstrap/cache` bisa ditulis (permission 775). Detail error ada di `storage/logs/laravel.log`.
- **Halaman 404 selain beranda**: file `.htaccess` belum ikut terupload.
- Aplikasi harus dipasang di **root domain atau subdomain**, bukan di subfolder.
