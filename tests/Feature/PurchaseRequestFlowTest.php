<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\User;
use App\Services\PurchaseRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeRequest(User $requester, Ingredient $ingredient): PurchaseRequest
    {
        $request = PurchaseRequest::create(['code' => 'PR-TEST', 'requester_id' => $requester->id, 'reason' => 'Stok susu menipis']);
        $request->items()->create(['ingredient_id' => $ingredient->id, 'item_name' => $ingredient->name, 'qty' => 1000, 'unit' => 'ml', 'est_price' => 20]);
        $request->recalculateEstimate();

        return $request;
    }

    public function test_full_flow_adds_stock_and_expense(): void
    {
        $owner = User::factory()->owner()->create();
        $employee = User::factory()->employee()->create();
        $milk = Ingredient::create(['name' => 'Susu', 'unit' => 'ml', 'stock' => 500, 'min_stock' => 1000]);
        $request = $this->makeRequest($employee, $milk);
        $service = app(PurchaseRequestService::class);

        $this->assertSame(20000, $request->fresh()->total_estimate);
        $this->assertFalse($employee->can('approve', $request));
        $this->assertTrue($owner->can('approve', $request));

        $service->approve($request, $owner);
        $this->actingAs($employee);
        $service->complete($request->fresh(), [$request->items->first()->id => 22], 'receipts/nota.jpg');

        $this->assertSame('completed', $request->fresh()->status);
        $this->assertEquals(1500, (float) $milk->fresh()->stock);
        $this->assertDatabaseHas('expenses', ['amount' => 22000, 'category' => 'bahan_baku']);
    }

    public function test_owner_cannot_approve_own_request(): void
    {
        $owner = User::factory()->owner()->create();
        $request = $this->makeRequest($owner, Ingredient::create(['name' => 'Gula', 'unit' => 'gram']));

        $this->assertFalse($owner->can('approve', $request));
        $this->expectException(ValidationException::class);
        app(PurchaseRequestService::class)->approve($request, $owner);
    }

    public function test_owner_request_is_auto_approved(): void
    {
        $owner = User::factory()->owner()->create();
        $request = $this->makeRequest($owner, Ingredient::create(['name' => 'Cup', 'unit' => 'pcs']));

        app(PurchaseRequestService::class)->autoApproveIfOwner($request);
        $this->assertSame('approved', $request->fresh()->status);

        $employeeRequest = $this->makeRequestCode(User::factory()->employee()->create());
        app(PurchaseRequestService::class)->autoApproveIfOwner($employeeRequest);
        $this->assertSame('submitted', $employeeRequest->fresh()->status);
    }

    private function makeRequestCode(User $requester): PurchaseRequest
    {
        return PurchaseRequest::create(['code' => 'PR-EMP', 'requester_id' => $requester->id, 'reason' => 'Butuh']);
    }

    public function test_supplier_contact_becomes_whatsapp_link(): void
    {
        $item = new PurchaseRequestItem(['supplier_contact' => '0812-3456-7890']);
        $this->assertSame('https://wa.me/6281234567890', $item->whatsappUrl());
    }

    public function test_reject_requires_reason(): void
    {
        $owner = User::factory()->owner()->create();
        $request = $this->makeRequest(User::factory()->employee()->create(), Ingredient::create(['name' => 'Kopi', 'unit' => 'gram']));

        $this->expectException(ValidationException::class);
        app(PurchaseRequestService::class)->reject($request, $owner, '  ');
    }

    public function test_employee_sees_only_own_requests(): void
    {
        $alice = User::factory()->employee()->create();
        $bob = User::factory()->employee()->create();
        $request = $this->makeRequest($alice, Ingredient::create(['name' => 'Teh', 'unit' => 'gram']));

        $this->assertTrue($alice->can('view', $request));
        $this->assertFalse($bob->can('view', $request));
        $this->actingAs($bob)->get("/staff/purchase-requests/{$request->id}")->assertNotFound();
    }
}
