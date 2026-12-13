<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeOrder(User $customer, string $menu = 'Cafe Latte', int $qty = 2): Order
    {
        return app(OrderService::class)->create($customer, [['menu_id' => Menu::where('name', $menu)->value('id'), 'qty' => $qty]], 'take_away');
    }

    public function test_order_stores_price_snapshot(): void
    {
        $customer = User::factory()->create();
        $order = $this->makeOrder($customer);

        Menu::where('name', 'Cafe Latte')->update(['price' => 99000]);

        $this->assertSame(56000, $order->total);
        $this->assertSame(28000, $order->items()->first()->price);
    }

    public function test_unavailable_menu_is_rejected(): void
    {
        Menu::where('name', 'Espresso')->update(['is_available' => false]);

        $this->expectException(ValidationException::class);
        $this->makeOrder(User::factory()->create(), 'Espresso');
    }

    public function test_status_can_only_move_forward(): void
    {
        $order = $this->makeOrder(User::factory()->create());

        $this->expectException(ValidationException::class);
        app(OrderService::class)->transition($order, 'completed');
    }

    public function test_completing_order_consumes_ingredients_by_recipe(): void
    {
        $order = $this->makeOrder(User::factory()->create(), 'Cafe Latte', 2);
        $milk = Ingredient::where('name', 'Susu Full Cream')->first();
        $before = (float) $milk->stock;

        $service = app(OrderService::class);
        foreach (['paid', 'processing', 'ready', 'completed'] as $status) {
            $service->transition($order->fresh(), $status);
        }

        $this->assertEquals($before - 400, (float) $milk->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['ingredient_id' => $milk->id, 'type' => 'out']);
    }

    public function test_customer_can_only_view_own_order(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $order = $this->makeOrder($alice);

        $this->assertTrue($alice->can('view', $order));
        $this->assertFalse($bob->can('view', $order));
        $this->assertTrue($alice->can('cancel', $order));
        $this->assertFalse($bob->can('cancel', $order));
    }
}
