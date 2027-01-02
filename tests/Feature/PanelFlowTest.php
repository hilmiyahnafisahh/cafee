<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchaseRequestResource\Pages\ListPurchaseRequests as OwnerList;
use App\Filament\Staff\Pages\MyAttendance;
use App\Filament\Staff\Pages\OrderQueue;
use App\Filament\Staff\Resources\PurchaseRequestResource\Pages\CreatePurchaseRequest;
use App\Filament\Staff\Resources\PurchaseRequestResource\Pages\ListPurchaseRequests;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\OrderService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PanelFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_employee_submits_owner_approves_employee_completes(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $employee = User::where('email', 'barista1@kopisenja.test')->first();
        $owner = User::where('role', 'owner')->first();
        $milk = Ingredient::where('name', 'Susu Full Cream')->first();
        $before = (float) $milk->stock;

        Filament::setCurrentPanel(Filament::getPanel('staff'));
        Livewire::actingAs($employee)->test(CreatePurchaseRequest::class)
            ->fillForm([
                'urgency' => 'high',
                'reason' => 'Susu menipis',
                'items' => [['ingredient_id' => $milk->id, 'item_name' => 'Susu Full Cream', 'qty' => 5000, 'unit' => 'ml', 'est_price' => 20,
                    'supplier' => 'Toko Susu', 'supplier_contact' => '081234567890', 'purchase_link' => 'https://contoh.test/susu']],
            ])
            ->call('create')->assertHasNoFormErrors();

        $request = PurchaseRequest::firstOrFail();
        $this->assertSame('submitted', $request->status);
        $this->assertSame(100000, $request->total_estimate);
        $this->assertSame(1, $owner->notifications()->count());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($owner)->test(OwnerList::class)->callTableAction('approve', $request);
        $this->assertSame('approved', $request->fresh()->status);

        Filament::setCurrentPanel(Filament::getPanel('staff'));
        Livewire::actingAs($employee)->test(ListPurchaseRequests::class)
            ->callTableAction('complete', $request->fresh(), [
                'prices' => [$request->items->first()->id => 22],
                'receipt_image' => [UploadedFile::fake()->image('nota.jpg')],
            ])->assertHasNoTableActionErrors();

        $this->assertSame('completed', $request->fresh()->status);
        $this->assertEquals($before + 5000, (float) $milk->fresh()->stock);
    }

    public function test_employee_clock_in_and_out_from_page(): void
    {
        $employee = User::where('role', 'karyawan')->first();
        Filament::setCurrentPanel(Filament::getPanel('staff'));

        Livewire::actingAs($employee)->test(MyAttendance::class)->callAction('clockIn');
        $this->assertNotNull($employee->attendances()->first()?->clock_in);

        Livewire::actingAs($employee)->test(MyAttendance::class)->callAction('clockOut');
        $this->assertNotNull($employee->attendances()->first()->clock_out);
    }

    public function test_queue_advances_order_and_consumes_stock(): void
    {
        $employee = User::where('role', 'karyawan')->first();
        $order = app(OrderService::class)->place(null, [['menu_id' => Menu::where('name', 'Americano')->value('id'), 'qty' => 1]], 'take_away', 'cash', null, null, $employee, 'A');
        Filament::setCurrentPanel(Filament::getPanel('staff'));

        $page = Livewire::actingAs($employee)->test(OrderQueue::class);
        $page->call('advance', $order->id)->call('advance', $order->id)->call('advance', $order->id);

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertDatabaseHas('stock_movements', ['reference_id' => $order->id, 'type' => 'out']);
    }

    public function test_owner_pages_render_after_seed(): void
    {
        $owner = User::where('role', 'owner')->first();
        foreach (['/admin', '/admin/cashier', '/admin/order-queue', '/admin/reports', '/admin/orders'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_staff_pages_render_after_seed(): void
    {
        $employee = User::where('role', 'karyawan')->first();
        foreach (['/staff', '/staff/cashier', '/staff/order-queue'] as $url) {
            $this->actingAs($employee)->get($url)->assertOk();
        }
    }
}
