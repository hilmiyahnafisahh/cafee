<?php

namespace Tests\Feature;

use App\Filament\Resources\PemesananResource\Pages\CreatePemesanan;
use App\Models\Barang;
use App\Models\Layanan;
use App\Models\Menu;
use App\Models\Pelanggan;
use App\Models\Pemesanan;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPesananTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_membuat_pesanan_dengan_tambahan(): void
    {
        $this->actingAs(User::where('user_group', 'admin')->firstOrFail());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $pelanggan = Pelanggan::create([
            'id_pelanggan' => 'PLG001', 'nama_pelanggan' => 'Sari', 'jenis_kelamin' => 'Perempuan',
            'alamat' => '-', 'no_telp' => '-', 'email' => 'sari@example.com',
        ]);

        Repeater::fake();

        Livewire::test(CreatePemesanan::class)
            ->fillForm(['DetailPesanan' => [['kategori_menu' => 'Minuman']]])
            ->fillForm([
                'id_pelanggan' => $pelanggan->id,
                'id_layanan' => Layanan::value('id'),
                'DetailPesanan' => [[
                    'kategori_menu' => 'Minuman',
                    'id_menu' => Menu::where('id_menu', 'MNM004')->value('id'),
                    'jumlah' => 2,
                    'subtotal' => 50000,
                    'topping' => [['id_barang' => 'BRG011', 'nama_barang' => 'Oat Milk', 'qty' => 1, 'harga' => 8000, 'subtotal' => 8000]],
                ]],
            ])
            ->set('data.DetailPesanan.0.kategori_menu', 'Minuman')
            ->set('data.DetailPesanan.0.id_menu', Menu::where('id_menu', 'MNM004')->value('id'))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(58000, Pemesanan::with('DetailPesanan')->firstOrFail()->subtotal);
        $this->assertEquals(58000, Pemesanan::query()->toBase()->value('subtotal'));
        $this->assertSame(99, Barang::where('id_barang', 'BRG011')->value('stok'));
    }
}
