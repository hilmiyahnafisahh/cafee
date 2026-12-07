<?php

namespace Database\Seeders;

use App\Models\Akun;
use App\Models\Barang;
use App\Models\Karyawan;
use App\Models\Layanan;
use App\Models\Menu;
use App\Models\Menubarang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->akunLogin();
        $this->dataAkuntansi();
        $this->dataCafe();
    }

    /** Password diambil dari env; kalau kosong dibuat acak dan ditampilkan sekali. */
    private function akunLogin(): void
    {
        foreach ([
            ['Admin Kopi Senja', 'admin@kopisenja.test', 'admin', 'SEED_ADMIN_PASSWORD'],
            ['Kasir Senja', 'kasir@kopisenja.test', 'kasir', 'SEED_KASIR_PASSWORD'],
        ] as [$nama, $email, $grup, $envKey]) {
            if (User::where('email', $email)->exists()) {
                continue;
            }

            $password = getenv($envKey) ?: Str::password(12, symbols: false);
            User::create(['name' => $nama, 'email' => $email, 'password' => $password, 'user_group' => $grup]);
            $this->command?->info("Login {$grup}: {$email} / {$password}");
        }

        foreach ([
            ['KRY001', 'Admin Kopi Senja', 'admin'],
            ['KRY002', 'Kasir Senja', 'kasir'],
        ] as [$kode, $nama, $jabatan]) {
            Karyawan::firstOrCreate(['id_karyawan' => $kode], [
                'nama' => $nama, 'alamat' => 'Bandung', 'no_telepon' => '081200000000',
                'status_karyawan' => 'aktif', 'jabatan' => $jabatan,
            ]);
        }
    }

    private function dataAkuntansi(): void
    {
        foreach ([
            ['1001', 'Kas', 'Asset'], ['1002', 'Perlengkapan', 'Asset'], ['1003', 'Persediaan Barang', 'Asset'],
            ['1004', 'Piutang', 'Asset'], ['1005', 'Peralatan', 'Asset'], ['2001', 'Utang Usaha', 'Hutang'],
            ['3001', 'Modal', 'Modal'], ['4001', 'Pendapatan Usaha', 'Pendapatan'], ['5001', 'Beban Gaji', 'Beban'],
            ['5002', 'Beban Listrik', 'Beban'], ['5003', 'Beban Air', 'Beban'], ['5004', 'Beban Perbaikan', 'Beban'],
            ['5005', 'Beban Sewa', 'Beban'],
        ] as [$kode, $nama, $jenis]) {
            Akun::firstOrCreate(['kode_akun' => $kode], ['nama_akun' => $nama, 'jenis_akun' => $jenis]);
        }

        foreach ([
            ['LYN001', 'Dine In', 'Dinikmati di tempat'],
            ['LYN002', 'Take Away', 'Dibawa pulang'],
        ] as [$kode, $nama, $deskripsi]) {
            Layanan::firstOrCreate(['id_layanan' => $kode], [
                'nama_layanan' => $nama, 'deskripsi' => $deskripsi, 'status_layanan' => 'Tersedia',
            ]);
        }
    }

    private function dataCafe(): void
    {
        // [kode, nama, stok, satuan, harga beli, harga jual] — harga jual > 0 berarti bisa jadi tambahan
        $barang = [];
        foreach ([
            ['BRG001', 'Biji Kopi', 500, 'porsi', 3000, 0],
            ['BRG002', 'Susu Segar', 300, 'porsi', 2000, 0],
            ['BRG003', 'Bubuk Matcha', 100, 'porsi', 3500, 0],
            ['BRG004', 'Bubuk Coklat', 100, 'porsi', 2500, 0],
            ['BRG005', 'Teh', 200, 'porsi', 800, 0],
            ['BRG006', 'Croissant Beku', 60, 'pcs', 9000, 0],
            ['BRG007', 'Kentang Beku', 80, 'porsi', 7000, 0],
            ['BRG008', 'Roti Tawar', 80, 'porsi', 4000, 0],
            ['BRG009', 'Beras', 100, 'porsi', 3000, 0],
            ['BRG010', 'Extra Shot Espresso', 200, 'shot', 3000, 6000],
            ['BRG011', 'Oat Milk', 100, 'porsi', 4000, 8000],
            ['BRG012', 'Sirup Karamel', 150, 'pump', 1500, 4000],
            ['BRG013', 'Whipped Cream', 100, 'porsi', 2000, 5000],
            ['BRG014', 'Boba', 150, 'porsi', 2000, 5000],
        ] as [$kode, $nama, $stok, $satuan, $beli, $jual]) {
            $barang[$kode] = Barang::firstOrCreate(['id_barang' => $kode], [
                'nama_barang' => $nama, 'stok' => $stok, 'satuan' => $satuan, 'harga_beli' => $beli, 'harga_jual' => $jual,
            ]);
        }

        // [kode, nama, kategori, harga, gambar, deskripsi, bahan]
        foreach ([
            ['MNM001', 'Espresso', 'Minuman', 15000, 'espresso', 'Satu shot kopi pekat.', ['BRG001']],
            ['MNM002', 'Americano', 'Minuman', 18000, 'americano', 'Espresso dengan air, ringan dan wangi.', ['BRG001']],
            ['MNM003', 'Cappuccino', 'Minuman', 24000, 'cappuccino', 'Espresso, susu, dan foam tebal.', ['BRG001', 'BRG002']],
            ['MNM004', 'Cafe Latte', 'Minuman', 25000, 'cafe-latte', 'Espresso dengan susu lembut.', ['BRG001', 'BRG002']],
            ['MNM005', 'Kopi Susu Senja', 'Minuman', 22000, 'kopi-susu-senja', 'Kopi susu gula aren khas kami.', ['BRG001', 'BRG002']],
            ['MNM006', 'Matcha Latte', 'Minuman', 27000, 'matcha-latte', 'Matcha dengan susu segar.', ['BRG003', 'BRG002']],
            ['MNM007', 'Coklat', 'Minuman', 25000, 'coklat', 'Coklat pekat yang creamy.', ['BRG004', 'BRG002']],
            ['MNM008', 'Lemon Tea', 'Minuman', 18000, 'lemon-tea', 'Teh segar dengan perasan lemon.', ['BRG005']],
            ['MKN001', 'Butter Croissant', 'Makanan', 22000, 'croissant', 'Renyah di luar, lembut di dalam.', ['BRG006']],
            ['MKN002', 'French Fries', 'Makanan', 20000, 'french-fries', 'Kentang goreng gurih.', ['BRG007']],
            ['MKN003', 'Roti Bakar Coklat', 'Makanan', 18000, 'roti-bakar', 'Roti bakar dengan olesan coklat.', ['BRG008', 'BRG004']],
            ['MKN004', 'Nasi Goreng Senja', 'Makanan', 30000, 'nasi-goreng', 'Nasi goreng dengan telur.', ['BRG009']],
        ] as [$kode, $nama, $kategori, $harga, $gambar, $deskripsi, $bahan]) {
            $menu = Menu::firstOrCreate(['id_menu' => $kode], [
                'nama_menu' => $nama, 'kategori_menu' => $kategori, 'harga_menu' => $harga,
                'deskripsi' => $deskripsi, 'gambar_menu' => "menu/{$gambar}.png",
            ]);

            foreach ($bahan as $kodeBarang) {
                Menubarang::firstOrCreate(['id_menu' => $menu->id, 'id_barang' => $barang[$kodeBarang]->id]);
            }
        }
    }
}
