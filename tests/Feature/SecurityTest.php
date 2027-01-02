<?php

namespace Tests\Feature;

use App\Filament\Staff\Pages\Cashier;
use App\Livewire\OrderDetail;
use App\Livewire\Shop;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PurchaseRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function menu(): Menu
    {
        return Menu::create([
            'category_id' => Category::firstOrCreate(['name' => 'Kopi'])->id,
            'name' => 'Latte', 'price' => 20000, 'is_available' => true,
        ]);
    }

    private function order(string $method, ?User $customer = null): Order
    {
        return app(OrderService::class)->place($customer ?? User::factory()->create(), [['menu_id' => $this->menu()->id, 'qty' => 1]], 'take_away', $method);
    }

    private function settle(Order $order, string $key, array $extra = [])
    {
        $gross = $order->total.'.00';

        return $this->postJson('/webhook/midtrans', $extra + [
            'order_id' => $order->code, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => 'settlement',
            'payment_type' => 'qris', 'signature_key' => hash('sha512', $order->code.'200'.$gross.$key),
        ]);
    }

    public function test_temporary_uploads_need_login_and_a_safe_file_type(): void
    {
        Storage::fake('tmp-for-tests');
        $url = app(GenerateSignedUploadUrl::class)->forLocal();
        $html = ['files' => [UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>')]];

        $this->postJson($url, $html)->assertUnauthorized();
        $this->actingAs(User::factory()->employee()->create());
        $this->postJson($url, $html)->assertUnprocessable();
        $this->postJson($url, ['files' => [UploadedFile::fake()->image('nota.jpg')]])->assertOk();
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
    }

    public function test_receipt_is_private_to_owner_and_requester(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('local')->put('receipts/a.jpg', 'nota');
        [$requester, $other] = User::factory()->employee()->count(2)->create();
        $request = PurchaseRequest::create(['code' => 'PR-1', 'requester_id' => $requester->id, 'reason' => 'x', 'receipt_image' => 'receipts/a.jpg']);
        $url = route('receipts.show', $request);

        $this->get($url)->assertRedirect('/login');
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($requester)->get($url)->assertOk();
        $this->actingAs(User::factory()->owner()->create())->get($url)->assertOk();
    }

    public function test_webhook_is_rejected_when_server_key_is_empty(): void
    {
        config(['services.midtrans.server_key' => null]);
        $order = $this->order('qris');

        $this->settle($order, '')->assertForbidden();
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_webhook_survives_malformed_payload(): void
    {
        config(['services.midtrans.server_key' => 'k']);
        $this->postJson('/webhook/midtrans', ['order_id' => ['x'], 'signature_key' => ['y']])->assertForbidden();
    }

    public function test_late_payment_for_cancelled_order_notifies_owner(): void
    {
        config(['services.midtrans.server_key' => 'k']);
        $owner = User::factory()->owner()->create();
        $order = $this->order('qris');
        app(OrderService::class)->transition($order, 'cancelled');

        $this->settle($order, 'k')->assertOk();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('paid', $order->payment()->first()->status);
        $this->assertStringContainsString($order->code, $owner->notifications()->first()->data['title']);
    }

    public function test_stale_order_cannot_be_completed_twice(): void
    {
        $order = $this->order('cash');
        $milk = Ingredient::create(['name' => 'Susu', 'unit' => 'ml', 'stock' => 100, 'min_stock' => 0]);
        $order->items->first()->menu->recipes()->create(['ingredient_id' => $milk->id, 'qty' => 10]);
        $order->update(['status' => 'ready']);
        $stale = Order::find($order->id);

        app(OrderService::class)->transition($order, 'completed');
        try {
            app(OrderService::class)->transition($stale, 'completed');
            $this->fail('Transisi kedua harus ditolak.');
        } catch (ValidationException) {
        }
        $this->assertEquals(90, (float) $milk->fresh()->stock);
    }

    public function test_stale_purchase_request_cannot_be_completed_twice(): void
    {
        $request = PurchaseRequest::create(['code' => 'PR-1', 'requester_id' => User::factory()->employee()->create()->id, 'reason' => 'x', 'status' => 'approved']);
        $request->items()->create(['item_name' => 'Susu', 'qty' => 1, 'unit' => 'ml', 'est_price' => 20]);
        $stale = PurchaseRequest::find($request->id);

        app(PurchaseRequestService::class)->complete($request, [], 'receipts/a.jpg');
        try {
            app(PurchaseRequestService::class)->complete($stale, [], 'receipts/b.jpg');
            $this->fail('Penyelesaian kedua harus ditolak.');
        } catch (ValidationException) {
        }
        $this->assertSame(1, Expense::count());
    }

    public function test_cash_is_not_accepted_for_qris_order(): void
    {
        $order = $this->order('qris');
        $this->actingAs(User::factory()->employee()->create());

        Livewire::test(Cashier::class)->callAction('confirmCash', arguments: ['order' => $order->id]);

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('pending', $order->payment()->first()->status);
    }

    public function test_cash_order_is_paid_by_cashier(): void
    {
        $order = $this->order('cash');
        $cashier = User::factory()->employee()->create();
        $this->actingAs($cashier);

        Livewire::test(Cashier::class)->callAction('confirmCash', arguments: ['order' => $order->id]);

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame($cashier->id, $order->fresh()->cashier_id);
        $this->assertSame('paid', $order->payment()->first()->status);
    }

    public function test_deactivated_user_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/pesanan')->assertOk();
        $user->update(['is_active' => false]);

        $this->get('/pesan')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_tampered_cart_is_cleaned(): void
    {
        $id = $this->menu()->id;

        Livewire::test(Shop::class)
            ->set('cart', [$id => ['qty' => -5, 'notes' => ['x']], 999 => 'rusak'])
            ->assertSet('cart', [$id => ['qty' => 1, 'notes' => '']])
            ->set('cart', [$id => ['qty' => 9999, 'notes' => 'ok']])
            ->assertSet('cart', [$id => ['qty' => 50, 'notes' => 'ok']]);
    }

    public function test_customer_cannot_flood_unpaid_orders(): void
    {
        $customer = User::factory()->create();
        foreach (range(1, 5) as $i) {
            $this->order('cash', $customer);
        }

        Livewire::actingAs($customer)->test(Shop::class)->call('add', Menu::first()->id)->call('checkout')->assertHasErrors('cart');
        $this->assertSame(5, $customer->orders()->count());
    }

    public function test_cancel_after_payment_shows_message(): void
    {
        $customer = User::factory()->create();
        $order = $this->order('cash', $customer);
        $page = Livewire::actingAs($customer)->test(OrderDetail::class, ['order' => $order]);
        app(OrderService::class)->receiveCash($order, User::factory()->employee()->create());

        $page->call('cancel')->assertForbidden();
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/admin/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
