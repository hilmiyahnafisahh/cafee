# PRD — Sistem Manajemen Cafe "Giant Hope Coffee"

| Item | Isi |
|---|---|
| Versi | 1.0 (draft rebuild total) |
| Tanggal | 13 Desember 2026 |
| Objek studi | Giant Hope Coffee (coffee shop) |
| Repo | `penjualanCafe` (Laravel 12) |
| Status | Menunggu konfirmasi asumsi (lihat §12) |

> **Catatan data objek:** Data profil Giant Hope Coffee (alamat, jam buka, daftar menu & harga riil, jumlah karyawan, supplier) **belum terverifikasi** dan harus dikumpulkan langsung dari owner (wawancara/observasi). Bagian §1.4 berisi *template* data yang perlu diisi. Seeder awal memakai data contoh dan wajib diganti sebelum demo/produksi.

---

## 1. PRODUCT

### 1.1 Problem
1. **Pemesanan customer masih manual** (lisan / chat WA) → antrean panjang, pesanan salah catat, sulit melacak status.
2. **Owner tidak punya gambaran real-time**: omzet harian, menu terlaris, stok bahan, kehadiran karyawan tersebar di buku/catatan terpisah.
3. **Stok bahan baku (kopi, susu, gula, cup, dll.) sering habis mendadak** karena tidak ada pencatatan keluar-masuk dan batas minimum.
4. **Pembelian barang oleh karyawan tidak terkontrol** — belanja langsung tanpa persetujuan, nota hilang, pengeluaran tidak tercatat.
5. **Absensi karyawan masih manual** → rekap jam kerja & gaji rawan salah dan sulit diaudit.

### 1.2 Solusi
Aplikasi web terpadu dengan 3 portal berbasis role:
- **Customer** → pesan menu online + bayar + pantau status pesanan.
- **Karyawan** → absen, proses pesanan, kelola stok, ajukan pembelian barang.
- **Owner** → akses penuh: dashboard, laporan, approval pengajuan, master data, user.

### 1.3 Target User
| Role | Profil | Kebutuhan utama |
|---|---|---|
| Owner | Pemilik Giant Hope Coffee, 1–2 orang | Pantau bisnis dari HP/laptop kapan saja, approve belanja |
| Karyawan | Barista / kasir / staff, ±3–10 orang, shift | Cepat absen, cepat update stok & pesanan |
| Customer | Pelanggan dine-in / take-away, mayoritas mobile | Lihat menu, pesan, bayar tanpa antre |

### 1.4 Data objek yang perlu dikumpulkan (template)
| Data | Sumber | Status |
|---|---|---|
| Profil usaha (nama, alamat, jam operasional, kontak, logo) | Owner | ☐ |
| Daftar menu: nama, kategori (coffee / non-coffee / food / snack), harga, foto, varian (hot/ice, size) | Papan menu / owner | ☐ |
| Daftar bahan baku + satuan + stok awal + stok minimum | Gudang / owner | ☐ |
| Resep (komposisi bahan per menu) untuk potong stok otomatis | Barista | ☐ |
| Daftar supplier | Owner | ☐ |
| Daftar karyawan, jabatan, jadwal shift, gaji pokok | Owner | ☐ |
| Metode pembayaran yang diterima (tunai, QRIS, transfer) | Owner | ☐ |
| Aturan jam masuk & toleransi telat | Owner | ☐ |
| Batas nominal pengajuan pembelian | Owner | ☐ |

### 1.5 Tujuan Aplikasi & Metrik Sukses
| Tujuan | Metrik (target 3 bulan) |
|---|---|
| Mempercepat pemesanan | ≥ 50% pesanan via web; waktu pesan < 2 menit |
| Transparansi keuangan | Laporan penjualan harian otomatis, 0 transaksi tak tercatat |
| Stok terkontrol | 0 kejadian bahan habis tanpa notifikasi |
| Pengeluaran terkontrol | 100% pembelian barang melalui pengajuan + approval |
| Absensi akurat | 100% karyawan absen via sistem, rekap bulanan otomatis |

### 1.6 Scope
**In scope (MVP):** auth multi-role, menu & pemesanan, pembayaran (tunai + QRIS/Midtrans), manajemen pesanan, stok bahan, resep, absensi, pengajuan pembelian + approval, laporan & dashboard owner.

**Out of scope (fase berikut):** loyalty/point member, multi-cabang, payroll lengkap + slip pajak, integrasi ojek online, aplikasi mobile native, forecasting AI.

---

## 2. FEATURE

### 2.1 Main Features
| # | Modul | Deskripsi |
|---|---|---|
| F1 | Autentikasi & Role | Login/register (customer), login karyawan & owner, logout, reset password |
| F2 | Katalog Menu | CRUD menu, kategori, foto, harga, status tersedia/habis |
| F3 | Pemesanan Customer | Keranjang, catatan (less sugar, dll.), tipe dine-in (no meja)/take-away, checkout |
| F4 | Pembayaran | Tunai (dikonfirmasi karyawan), QRIS/VA via Midtrans + webhook |
| F5 | Manajemen Pesanan | Antrean pesanan untuk karyawan, ubah status, riwayat customer |
| F6 | Stok Bahan | Master bahan, stok masuk/keluar/penyesuaian, stok minimum + alert |
| F7 | Resep | Mapping menu → bahan; stok otomatis berkurang saat pesanan *completed* |
| F8 | Absensi | Clock-in / clock-out, status hadir/telat/izin/sakit, rekap |
| F9 | Pengajuan Pembelian | Karyawan ajukan beli barang → owner approve/reject → realisasi + upload nota → stok masuk |
| F10 | Dashboard & Laporan | Omzet, menu terlaris, pengeluaran, laba kotor, stok kritis, kehadiran; export PDF/Excel |
| F11 | Manajemen User | Owner kelola akun karyawan (aktif/nonaktif) |
| F12 | Audit Log | Catat aksi penting (approve, ubah stok, ubah harga) |

### 2.2 Role & Permission Matrix
✅ = boleh, 🔸 = terbatas (milik sendiri), ❌ = tidak boleh

| Permission | Owner | Karyawan | Customer |
|---|:-:|:-:|:-:|
| Lihat menu | ✅ | ✅ | ✅ |
| CRUD menu & harga | ✅ | ❌ | ❌ |
| Ubah status menu tersedia/habis | ✅ | ✅ | ❌ |
| Buat pesanan | ✅ | ✅ (pesanan kasir) | 🔸 |
| Lihat pesanan | ✅ semua | ✅ semua hari ini | 🔸 |
| Ubah status pesanan | ✅ | ✅ | ❌ (hanya batal saat *pending*) |
| Konfirmasi pembayaran tunai | ✅ | ✅ | ❌ |
| Lihat stok | ✅ | ✅ | ❌ |
| Stok masuk/keluar/penyesuaian | ✅ | ✅ (tercatat di log) | ❌ |
| CRUD master bahan & resep | ✅ | ❌ | ❌ |
| Absen | ❌ | 🔸 | ❌ |
| Lihat rekap absensi | ✅ semua | 🔸 | ❌ |
| Buat pengajuan pembelian | ✅ | 🔸 | ❌ |
| Approve / reject pengajuan | ✅ | ❌ | ❌ |
| Dashboard & laporan keuangan | ✅ | ❌ | ❌ |
| Kelola user karyawan | ✅ | ❌ | ❌ |
| Lihat audit log | ✅ | ❌ | ❌ |

### 2.3 Workflow

**W1 — Pemesanan customer**
```
Customer login → pilih menu → keranjang → checkout (dine-in/take-away)
 → pilih bayar:
    • QRIS/VA → Midtrans → webhook "settlement" → pembayaran = paid
    • Tunai  → status "menunggu bayar" → karyawan konfirmasi di kasir
 → status pesanan: pending → paid → processing → ready → completed
                         ↘ cancelled (oleh customer saat pending / oleh sistem saat expired)
 → saat completed: stok bahan dipotong sesuai resep
```

**W2 — Absensi karyawan**
```
Karyawan login → klik Clock-in (sekali per hari)
 → sistem catat jam; jika > jam_masuk + toleransi → status "telat"
 → akhir shift: Clock-out → durasi kerja dihitung
 → Owner lihat rekap harian/bulanan
```

**W3 — Pengelolaan stok**
```
Stok masuk (dari pembelian disetujui) / keluar (pemakaian, rusak) / penyesuaian (stock opname)
 → setiap mutasi tercatat (siapa, kapan, alasan)
 → jika stok ≤ stok_minimum → notifikasi ke owner & karyawan
```

**W4 — Pengajuan pembelian barang**
```
Karyawan buat pengajuan (item, qty, estimasi harga, alasan, urgensi) → status: submitted
 → Owner review → approved / rejected (wajib alasan jika reject)
 → approved: karyawan belanja → input harga riil + upload nota
 → sistem: stok masuk otomatis + catat pengeluaran → status: completed
```

---

## 3. DATA MODEL (ringkas)

| Tabel | Kolom penting |
|---|---|
| `users` | id, name, email, phone, password, role (`owner`/`karyawan`/`customer`), is_active |
| `employees` | user_id, position, shift_start, shift_end, base_salary, joined_at |
| `categories` | id, name |
| `menus` | category_id, name, description, price, image, is_available |
| `ingredients` | name, unit (gram/ml/pcs), stock, min_stock, last_price |
| `recipes` | menu_id, ingredient_id, qty |
| `orders` | code, user_id, cashier_id (nullable), type (dine_in/take_away), table_no, status, subtotal, total, notes |
| `order_items` | order_id, menu_id, qty, price (snapshot), notes |
| `payments` | order_id, method (cash/qris/va), amount, status (pending/paid/failed/expired), midtrans_order_id, paid_at |
| `stock_movements` | ingredient_id, user_id, type (in/out/adjust), qty, reference_type/id, reason |
| `attendances` | user_id, date, clock_in, clock_out, status (hadir/telat/izin/sakit/alpha), note |
| `purchase_requests` | code, requester_id, approver_id, status (submitted/approved/rejected/completed), reason, reject_reason, total_estimate, total_actual, receipt_image, approved_at |
| `purchase_request_items` | purchase_request_id, ingredient_id (nullable), item_name, qty, unit, est_price, actual_price |
| `expenses` | category, amount, date, reference, user_id |
| `activity_logs` | user_id, action, subject_type/id, changes (json) |

---

## 4. BUSINESS RULES
1. Semua fitur selain landing & katalog publik **wajib login**.
2. Role ditentukan saat pembuatan akun; **customer hanya bisa register sendiri**, akun karyawan dibuat owner.
3. Customer hanya boleh melihat/membatalkan **pesanan miliknya**, dan batal hanya saat status `pending`.
4. Menu `is_available = false` tidak bisa ditambahkan ke keranjang.
5. Harga di `order_items` adalah **snapshot** saat checkout (perubahan harga tidak mengubah pesanan lama).
6. Pesanan QRIS yang tidak dibayar dalam **15 menit** → `expired/cancelled`.
7. Status pembayaran QRIS hanya diubah oleh **webhook Midtrans terverifikasi signature**, bukan dari redirect browser.
8. Transisi status pesanan hanya maju sesuai urutan (tidak boleh `completed → processing`).
9. Stok tidak boleh negatif; jika bahan tidak cukup, pesanan tetap bisa diproses tapi muncul peringatan & log.
10. Karyawan hanya boleh **1 clock-in & 1 clock-out per hari**; tidak bisa edit absensi sendiri (koreksi oleh owner).
11. Pengajuan pembelian: qty > 0, estimasi harga > 0, alasan wajib; hanya owner yang bisa approve; pengaju **tidak bisa approve pengajuannya sendiri**.
12. Pengajuan `approved` wajib upload nota sebelum `completed`.
13. Setiap perubahan stok, harga, dan approval tercatat di audit log.

---

## 5. TECHNICAL

| Aspek | Pilihan |
|---|---|
| Framework | **Laravel 12** (tetap, sesuai repo saat ini) |
| Bahasa | PHP 8.2+, JavaScript (Alpine.js) |
| Frontend | Blade + **Livewire 3** (portal customer & karyawan), **Filament 3** (panel owner — sudah terpasang) |
| Styling | Tailwind CSS (via Vite) |
| Database | MySQL 8 / MariaDB (XAMPP untuk lokal) |
| Auth | Laravel session auth (Breeze/Fortify), satu tabel `users` + kolom `role`; middleware `role:owner,karyawan` |
| Authorization | Laravel **Policies & Gates** per model (OrderPolicy, PurchaseRequestPolicy, AttendancePolicy, dst.) |
| Payment | Midtrans Snap (QRIS/VA) — `midtrans/midtrans-php` sudah ada |
| Storage | `storage/app/public` (foto menu, nota) via `php artisan storage:link`; validasi tipe & ukuran |
| PDF/Export | `barryvdh/laravel-dompdf` (sudah ada), opsional `maatwebsite/excel` |
| Queue/Notif | Database queue + Laravel Notifications (email / database notification) |
| Scheduler | `schedule:run` → expire pesanan, cek stok minimum, rekap absensi alpha |
| Version Control | Git (branch per fitur, PR ke `main`) |
| Deployment | Shared hosting / VPS (lihat `PANDUAN-HOSTING.md`); `.env` produksi `APP_DEBUG=false`, HTTPS wajib (webhook Midtrans) |
| AI Agent | Claude Code / Codex |

### 5.1 Struktur Route (rencana)
```
/                     landing + menu publik
/login, /register     auth
/customer/*           menu, keranjang, checkout, pesanan saya        (role: customer)
/staff/*              dashboard, pesanan, stok, absensi, pengajuan   (role: karyawan)
/admin  (Filament)    semua resource + dashboard owner               (role: owner)
/webhook/midtrans     callback pembayaran (tanpa CSRF, verifikasi signature)
```

### 5.2 Project Rules (untuk developer & AI agent)
```
STACK : Laravel 12 • PHP 8.2 • MySQL • Livewire 3 • Filament 3 • Tailwind
RULES :
✓ Inspect arsitektur & konvensi sebelum mengubah file
✓ Urutan kerja: migration → model → policy → form request/validation → UI → tests
✓ Gunakan migration (jangan ubah DB manual), Form Request / Livewire rules untuk validasi
✓ Semua akses data lewat Policy; jangan cek role manual di view saja
✓ Jangan ubah file yang tidak terkait task
✓ Penamaan: tabel & kolom bahasa Inggris snake_case, UI bahasa Indonesia
✓ Tulis test untuk perilaku penting (authorization, status transition, stok, approval)
✓ Jalankan `php artisan test` & `vendor/bin/pint` sebelum commit
✓ Jangan commit .env, AKUN-LOGIN.txt, atau kredensial
```

### 5.3 Catatan migrasi dari kode lama
Repo saat ini sudah memiliki: Filament admin (Barang, Menu, Pemesanan, Pembayaran, Pembelian, Karyawan, Penggajian, Jurnal, BukuBesar, Cashflow, dll.), portal pelanggan & kasir dengan **session guard custom** (`pelanggan.session`, `kasir.session`), kolom `users.user_group`, dan integrasi Midtrans. Untuk rebuild:
- Satukan login ke tabel `users` + `role` (ganti guard session custom).
- Modul akuntansi (Jurnal, Buku Besar) → dipertahankan sebagai fitur owner **fase 2** atau dihapus (perlu keputusan).
- Tabel lama berbahasa Indonesia → migrasi ke skema baru di §3 dengan seeder pemindah data bila data lama perlu dipertahankan.

---

## 6. QUALITY

### 6.1 Validation
| Form | Aturan |
|---|---|
| Register | name required\|max:100; email required\|email\|unique; phone required\|numeric; password min:8\|confirmed |
| Menu | name required\|max:100; price required\|integer\|min:0; category_id exists; image image\|mimes:jpg,png,webp\|max:2048 |
| Checkout | items min:1; qty integer\|min:1\|max:50; type in:dine_in,take_away; table_no required_if:type,dine_in |
| Stok mutasi | ingredient_id exists; type in:in,out,adjust; qty numeric\|gt:0; reason required untuk out/adjust |
| Absensi | hanya 1 record per user per tanggal (unique index user_id+date) |
| Pengajuan | items min:1; item_name required; qty gt:0; est_price gt:0; reason required\|max:500; receipt mimes:jpg,png,pdf\|max:4096 |
| Reject | reject_reason required |

### 6.2 Testing (PHPUnit / Pest, `RefreshDatabase`)
- **Auth:** guest diarahkan ke login; role salah → 403 di setiap prefix route.
- **Authorization:** customer A tidak bisa melihat/membatalkan pesanan customer B; karyawan tidak bisa akses `/admin`; karyawan tidak bisa approve pengajuan.
- **Order:** checkout menyimpan harga snapshot; menu habis ditolak; transisi status ilegal ditolak.
- **Payment:** webhook dengan signature salah → ditolak; settlement valid → `paid`.
- **Stok:** pesanan completed memotong stok sesuai resep; alert saat ≤ min_stock.
- **Absensi:** clock-in kedua di hari yang sama ditolak; status telat terhitung benar.
- **Pengajuan:** alur submitted → approved → purchased → completed menambah stok & expense; reject wajib alasan.
- Target coverage fitur inti ≥ 70%; test dijalankan di setiap PR.

### 6.3 Security
- Password hash bcrypt; rate limit login/register (`throttle:10,1` sudah dipakai).
- CSRF aktif di semua form (kecuali webhook yang diverifikasi signature server key).
- Policy di setiap query (`$this->authorize`) — cegah IDOR pada `/pesanan/{id}`.
- Mass assignment aman (`$fillable`), tanpa raw query yang menyusun input user.
- Upload: validasi MIME & ukuran, nama file di-random, simpan di luar `public/` kecuali via storage link.
- Output Blade di-escape (`{{ }}`), hindari `{!! !!}` untuk input user.
- Secret (Midtrans key, DB, mail) hanya di `.env`; `APP_DEBUG=false` di produksi; HTTPS.
- Akun karyawan nonaktif tidak bisa login; session regenerate saat login.
- Audit log untuk aksi sensitif; backup database harian.

---

## 7. NON-FUNCTIONAL
- Responsif mobile-first (customer & karyawan dominan di HP).
- Halaman utama < 2 detik pada koneksi 4G.
- Zona waktu `Asia/Jakarta`, format Rupiah `Rp 25.000`.
- Bahasa UI: Indonesia.

## 8. MILESTONE (usulan)
| Sprint | Output |
|---|---|
| 1 | Skema DB baru, auth + role + policy, seeder data Giant Hope Coffee |
| 2 | Menu, keranjang, checkout, pembayaran tunai & Midtrans |
| 3 | Portal karyawan: antrean pesanan, absensi |
| 4 | Stok, resep, pengajuan pembelian + approval |
| 5 | Dashboard & laporan owner, export, audit log |
| 6 | Testing menyeluruh, hardening security, deploy |

## 9. Asumsi & Risiko yang Perlu Dikonfirmasi
1. Data riil Giant Hope Coffee (menu, harga, bahan, karyawan) — **belum tersedia**, perlu dikumpulkan.
2. Apakah absensi perlu validasi lokasi (GPS/IP Wi-Fi cafe) atau foto selfie? (MVP: tanpa)
3. Apakah karyawan dibedakan jabatan (kasir vs barista) dengan permission berbeda? (MVP: satu role karyawan)
4. Modul akuntansi lama (jurnal, buku besar, penggajian) dipertahankan atau tidak?
5. Data lama di database perlu dimigrasi atau mulai bersih?
6. Customer wajib login atau boleh pesan sebagai tamu via QR meja?
7. Risiko: webhook Midtrans butuh domain HTTPS publik — tidak bisa diuji penuh di XAMPP lokal tanpa tunnel (ngrok).
