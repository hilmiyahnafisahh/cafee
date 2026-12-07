<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'id_pembayaran',
        'order_id',
        'id_pemesanan',
        'id_karyawan',
        'midtrans_order_id',
        'metode_pembayaran',
        'tanggal_pembayaran',
        'total_pembayaran',
        'status_pembayaran',
    ];

    protected $casts = [
        'tanggal_pembayaran' => 'datetime',
        'total_pembayaran'   => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELASI
    |--------------------------------------------------------------------------
    */

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan');
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan');
    }

    public function catatJurnal(): void
    {
        $jumlah = (float) $this->total_pembayaran;
        $kas = Akun::where('jenis_akun', 'Asset')->orderBy('kode_akun')->first();
        $pendapatan = Akun::where('jenis_akun', 'Pendapatan')->orderBy('kode_akun')->first();

        if ($jumlah <= 0 || ! $kas || ! $pendapatan
            || Jurnal::where('no_referensi', $this->id_pembayaran)->exists()) {
            return;
        }

        $jurnal = Jurnal::create([
            'tgl'          => now()->toDateString(),
            'no_referensi' => $this->id_pembayaran,
            'deskripsi'    => 'Penjualan ' . ($this->pemesanan->id_pesanan ?? $this->id_pembayaran),
        ]);

        $jurnal->jurnaldetail()->create(['akun_id' => $kas->id, 'deskripsi' => 'Setoran pembayaran', 'debit' => $jumlah, 'credit' => 0]);
        $jurnal->jurnaldetail()->create(['akun_id' => $pendapatan->id, 'deskripsi' => 'Pendapatan penjualan', 'debit' => 0, 'credit' => $jumlah]);
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE KODE PEMBAYARAN
    |--------------------------------------------------------------------------
    */

    public static function getKodePembayaran()
    {
        // ambil data pembayaran terakhir
        $lastPembayaran = self::orderBy('id', 'desc')->first();

        // kalau belum ada data
        if (!$lastPembayaran) {
            return 'BYR-0001';
        }

        // ambil angka dari kode terakhir
        // contoh: BYR-0001 -> 1
        $lastNumber = (int) str_replace(
            'BYR-',
            '',
            $lastPembayaran->id_pembayaran
        );

        // tambah 1
        $newNumber = $lastNumber + 1;

        // format ulang
        return 'BYR-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTO GENERATE SAAT CREATE
    |--------------------------------------------------------------------------
    */

    protected static function booted()
    {
        // Catat jurnal begitu pembayaran lunas (kasir, admin, maupun Midtrans)
        static::saved(function (self $pembayaran) {
            if ($pembayaran->status_pembayaran === 'lunas') {
                $pembayaran->catatJurnal();
            }
        });

        static::creating(function ($pembayaran) {

            // otomatis isi id_pembayaran jika kosong
            if (empty($pembayaran->id_pembayaran)) {

                $pembayaran->id_pembayaran =
                    self::getKodePembayaran();
            }
        });
    }
}