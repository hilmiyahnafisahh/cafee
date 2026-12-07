<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Jurnal;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CafeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function pelanggan(): void
    {
        $this->post('/pelanggan/register', [
            'name' => 'Budi', 'email' => 'budi@example.com', 'no_telp' => '08123', 'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Jalan', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('pelanggan.dashboard'));
    }

    private function pesanKopi(): void
    {
        $this->post('/pelanggan/keranjang/tambah', [
            'id_produk' => 'MNM003', 'qty' => 2, 'suhu' => 'Dingin', 'gula' => 'Less Sugar',
            // harga palsu dari browser harus diabaikan
            'toppings' => ['BRG010' => ['included' => 1, 'qty' => 1, 'harga' => 1]],
        ])->assertSessionHasNoErrors();
    }

    public function test_alur_pesan_sampai_kasir_menerima_tunai(): void
    {
        $this->get('/')->assertOk()->assertSee('Kopi Senja');
        $this->pelanggan();

        foreach (['/pelanggan/dashboard', '/pelanggan/menu/MNM003', '/pelanggan/menu/MKN001'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->pesanKopi();
        $this->get('/pelanggan/keranjang')->assertOk()->assertSee('Dingin');

        $this->post('/pelanggan/checkout', ['metode_pembayaran' => 'tunai'])->assertOk();

        $pesanan = Pemesanan::with('DetailPesanan')->firstOrFail();
        $this->assertSame(54000, $pesanan->subtotal); // 2 x 24.000 + 6.000
        $this->assertSame('Dingin, Less Sugar', $pesanan->DetailPesanan->first()->catatan);
        $this->assertSame(199, Barang::where('id_barang', 'BRG010')->value('stok'));

        $this->get('/pelanggan/pesanan?status=semua')->assertOk()->assertSee('54.000');
        $this->get('/pelanggan/riwayat')->assertOk();

        $kasir = User::where('user_group', 'kasir')->firstOrFail();
        $this->withSession(['kasir_user_id' => $kasir->id, 'kasir_user_name' => $kasir->name]);

        foreach ([
            '/kasir/dashboard', '/kasir/pesanan', '/kasir/pesanan?status=semua', '/kasir/pembayaran',
            '/kasir/pembayaran?status=semua', '/kasir/stok-menu', '/kasir/stok-menu?tab=barang',
            '/kasir/laporan-penjualan', '/kasir/laporan-penjualan/pdf',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->post('/kasir/pembayaran/' . Pembayaran::first()->id . '/bayar')->assertSessionHas('success');
        $this->assertSame('lunas', Pembayaran::first()->status_pembayaran);
        $this->assertSame('selesai', Pemesanan::first()->status_pemesanan);
        $this->assertSame(1, Jurnal::count());
    }

    public function test_qris_ditolak_dengan_sopan_jika_midtrans_belum_diisi(): void
    {
        config(['services.midtrans.server_key' => null]);
        $this->pelanggan();
        $this->pesanKopi();

        $this->post('/pelanggan/checkout', ['metode_pembayaran' => 'qris'])->assertSessionHas('error');
        $this->assertSame(0, Pemesanan::count());
    }

    public function test_halaman_terlindungi(): void
    {
        $this->get('/pengiriman-email/kirim/1')->assertRedirect('/admin/login');
        $this->get('/laporan/penjualan/pdf')->assertRedirect('/admin/login');
        $this->get('/kasir/dashboard')->assertRedirect(route('kasir.login'));
        $this->postJson('/api/midtrans/callback', ['order_id' => 'PAY-1-1', 'transaction_status' => 'settlement'])->assertForbidden();

        $kasir = User::where('user_group', 'kasir')->firstOrFail();
        $this->actingAs($kasir)->get('/admin')->assertForbidden();
        $this->actingAs($kasir)->get('/laporan/penjualan/pdf')->assertForbidden();
    }

    public function test_semua_halaman_admin_terbuka(): void
    {
        // satu transaksi lunas supaya halaman laporan punya data
        $this->pelanggan();
        $this->pesanKopi();
        $this->post('/pelanggan/checkout', ['metode_pembayaran' => 'tunai']);
        Pembayaran::first()->update(['status_pembayaran' => 'lunas']);

        $this->actingAs(User::where('user_group', 'admin')->firstOrFail());
        $panel = Filament::getPanel('admin');
        Filament::setCurrentPanel($panel);

        $urls = ['/admin'];
        foreach ($panel->getResources() as $resource) {
            foreach (['index', 'create'] as $page) {
                if (array_key_exists($page, $resource::getPages())) {
                    $urls[] = $resource::getUrl($page);
                }
            }
            $record = $resource::getModel()::query()->first();
            foreach (['edit', 'view'] as $page) {
                if ($record && array_key_exists($page, $resource::getPages())) {
                    $urls[] = $resource::getUrl($page, ['record' => $record]);
                }
            }
        }
        foreach ($panel->getPages() as $page) {
            $urls[] = $page::getUrl();
        }

        $id = Pembayaran::first()->id;
        array_push(
            $urls,
            '/laporan/laba-rugi/pdf', '/laporan/jurnal-umum/pdf', '/laporan/buku-besar/pdf', '/laporan/penjualan/pdf',
            '/pembelian/pdf', "/admin/pembayaran/{$id}/invoice", "/admin/pembayaran/{$id}/send-invoice",
            '/admin/pembayaran/' . Pemesanan::first()->id . '/create',
        );

        $gagal = [];
        foreach (array_unique($urls) as $url) {
            $response = $this->get($url);
            if ($response->status() >= 400) {
                $gagal[] = $response->status() . " {$url} : " . substr((string) $response->exception?->getMessage(), 0, 200);
            }
        }

        $this->assertSame([], $gagal);
    }
}
