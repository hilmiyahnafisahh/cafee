<?php

namespace Tests\Feature;

use App\Filament\Staff\Pages\Cashier;
use App\Livewire\OrderDetail;
use App\Livewire\Shop;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerOrderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Kopi Senja');
        $this->get('/pesan')->assertOk()->assertSee('Mau ngopi apa hari ini?');
        $this->get('/login')->assertOk();
        $this->get('/daftar')->assertOk();
    }

    public function test_customer_can_register_and_is_sent_to_shop(): void
    {
        $this->post('/daftar', [
            'name' => 'Budi', 'email' => 'budi@contoh.test', 'phone' => '081234567890',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/pesan');

        $this->assertDatabaseHas('users', ['email' => 'budi@contoh.test', 'role' => 'customer']);
    }

    public function test_login_redirects_by_role(): void
    {
        $owner = User::factory()->owner()->create(['password' => 'rahasia123']);
        $employee = User::factory()->employee()->create(['password' => 'rahasia123']);

        $this->post('/login', ['email' => $owner->email, 'password' => 'rahasia123'])->assertRedirect('/admin');
        $this->post('/logout');
        $this->post('/login', ['email' => $employee->email, 'password' => 'rahasia123'])->assertRedirect('/staff');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123', 'is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_checkout_redirects_to_login_and_keeps_cart(): void
    {
        $menu = Menu::first();

        Livewire::test(Shop::class)->call('add', $menu->id)->call('checkout')->assertRedirect('/login');
        $this->assertSame(1, session('cart')[$menu->id]['qty']);
    }

    public function test_customer_checkout_cash_creates_pending_order(): void
    {
        $customer = User::factory()->create();
        $menu = Menu::where('name', 'Cafe Latte')->first();

        Livewire::actingAs($customer)->test(Shop::class)
            ->call('add', $menu->id)->call('add', $menu->id)
            ->set('type', 'dine_in')->set('table_no', '5')
            ->call('checkout')->assertHasNoErrors();

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame(56000, $order->total);
        $this->assertSame('cash', $order->payment->method);
        $this->assertSame('5', $order->table_no);
    }

    public function test_dine_in_requires_table_number(): void
    {
        Livewire::actingAs(User::factory()->create())->test(Shop::class)
            ->call('add', Menu::first()->id)->set('type', 'dine_in')->call('checkout')
            ->assertHasErrors('table_no');
    }

    public function test_qris_is_rejected_when_midtrans_not_configured(): void
    {
        config(['services.midtrans.server_key' => null]);
        $this->assertFalse(MidtransService::enabled());

        Livewire::actingAs(User::factory()->create())->test(Shop::class)
            ->call('add', Menu::first()->id)->set('method', 'qris')->call('checkout')
            ->assertHasErrors('method');
    }

    public function test_customer_cannot_open_other_customers_order(): void
    {
        $alice = User::factory()->create();
        $order = app(OrderService::class)->place($alice, [['menu_id' => Menu::first()->id, 'qty' => 1]], 'take_away', 'cash');

        $this->actingAs($alice)->get("/pesanan/{$order->code}")->assertOk()->assertSee($order->code);
        $this->actingAs(User::factory()->create())->get("/pesanan/{$order->code}")->assertForbidden();
        $this->actingAs(User::factory()->employee()->create())->get("/pesanan/{$order->code}")->assertForbidden();
    }

    public function test_customer_can_cancel_pending_order(): void
    {
        $alice = User::factory()->create();
        $order = app(OrderService::class)->place($alice, [['menu_id' => Menu::first()->id, 'qty' => 1]], 'take_away', 'cash');

        Livewire::actingAs($alice)->test(OrderDetail::class, ['order' => $order])->call('cancel');

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_cashier_cash_order_is_paid_immediately(): void
    {
        $cashier = User::factory()->employee()->create();
        $order = app(OrderService::class)->place(null, [['menu_id' => Menu::first()->id, 'qty' => 2]], 'dine_in', 'cash', '3', null, $cashier, 'Andi');

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('paid', $order->payment->status);
    }

    public function test_cashier_page_takes_payment(): void
    {
        $cashier = User::factory()->employee()->create();
        $menu = Menu::first();

        Livewire::actingAs($cashier)->test(Cashier::class)
            ->call('add', $menu->id)->set('cashReceived', 100000)->call('pay')->assertHasNoErrors();

        $this->assertSame(1, Order::where('cashier_id', $cashier->id)->where('status', 'paid')->count());
    }

    public function test_midtrans_webhook_verifies_signature_and_marks_paid(): void
    {
        config(['services.midtrans.server_key' => 'SB-test-key', 'services.midtrans.client_key' => 'SB-client']);
        $order = app(OrderService::class)->place(User::factory()->create(), [['menu_id' => Menu::first()->id, 'qty' => 1]], 'take_away', 'qris');
        $gross = $order->total.'.00';
        $payload = ['order_id' => $order->code, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => 'settlement', 'payment_type' => 'qris'];

        $this->postJson('/webhook/midtrans', $payload + ['signature_key' => 'salah'])->assertForbidden();
        $this->assertSame('pending', $order->fresh()->status);

        $payload['signature_key'] = hash('sha512', $order->code.'200'.$gross.'SB-test-key');
        $this->postJson('/webhook/midtrans', $payload)->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_unpaid_qris_orders_expire(): void
    {
        $order = app(OrderService::class)->place(User::factory()->create(), [['menu_id' => Menu::first()->id, 'qty' => 1]], 'take_away', 'qris');
        $order->forceFill(['created_at' => now()->subHour()])->save();

        $this->artisan('orders:expire')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_owner_report_page_and_pdf(): void
    {
        $owner = User::factory()->owner()->create();
        app(OrderService::class)->place(null, [['menu_id' => Menu::first()->id, 'qty' => 1]], 'take_away', 'cash', null, null, $owner, 'X');

        $this->actingAs($owner)->get('/admin/reports')->assertOk()->assertSee('Laporan Keuangan');
        $this->actingAs($owner)->get('/admin/laporan/pdf?from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs(User::factory()->employee()->create())->get('/admin/laporan/pdf?from=2026-01-01&to=2026-01-02')->assertForbidden();
    }

    public function test_low_stock_notifies_owner(): void
    {
        $owner = User::where('role', 'owner')->first();
        $ingredient = Ingredient::where('name', 'Bubuk Matcha')->first(); // stok 800, min 250

        app(StockService::class)->move($ingredient, 'out', 600, 'tes');

        $this->assertSame(1, $owner->notifications()->count());
    }

    public function test_home_add_button_puts_menu_in_cart(): void
    {
        $menu = Menu::query()->where('is_available', true)->firstOrFail();

        $this->get('/')->assertSee(route('shop', ['tambah' => $menu->id]));
        $this->get(route('shop', ['tambah' => $menu->id]))->assertRedirect(route('shop'));

        $this->assertSame(1, session('cart')[$menu->id]['qty']);
    }

    public function test_low_stock_notification_links_to_the_recipient_panel(): void
    {
        $ingredient = Ingredient::query()->firstOrFail();
        $ingredient->update(['stock' => $ingredient->min_stock + 1]);

        app(StockService::class)->move($ingredient, 'out', 1, 'uji');

        foreach ([User::ROLE_OWNER => '/admin/ingredients', User::ROLE_EMPLOYEE => '/staff/ingredients'] as $role => $url) {
            $data = User::query()->where('role', $role)->firstOrFail()->notifications()->firstOrFail()->data;
            $this->assertSame($url, $data['actions'][0]['url']);
        }
    }
}
