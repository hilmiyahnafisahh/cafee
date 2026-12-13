<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_panels(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/staff')->assertRedirect('/staff/login');
    }

    public function test_owner_can_open_owner_panel_but_not_staff_panel(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get('/admin')->assertOk();
        $this->actingAs($owner)->get('/staff')->assertForbidden();
    }

    public function test_employee_can_open_staff_panel_but_not_owner_panel(): void
    {
        $employee = User::factory()->employee()->create();

        $this->actingAs($employee)->get('/staff')->assertOk();
        $this->actingAs($employee)->get('/admin')->assertForbidden();
    }

    public function test_customer_and_inactive_users_cannot_open_panels(): void
    {
        $customer = User::factory()->create();
        $inactiveOwner = User::factory()->owner()->create(['is_active' => false]);

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/staff')->assertForbidden();
        $this->actingAs($inactiveOwner)->get('/admin')->assertForbidden();
    }

    public function test_owner_pages_render(): void
    {
        $this->seed();
        $owner = User::where('role', 'owner')->first();

        foreach (['/admin/menus', '/admin/menus/create', '/admin/ingredients', '/admin/orders', '/admin/purchase-requests',
            '/admin/purchase-requests/create', '/admin/attendances', '/admin/users', '/admin/users/create', '/admin/expenses',
            '/admin/stock-movements', '/admin/activity-logs', '/admin/cafe-settings', '/admin/categories'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_staff_pages_render(): void
    {
        $this->seed();
        $employee = User::where('role', 'karyawan')->first();

        foreach (['/staff/my-attendance', '/staff/orders', '/staff/ingredients', '/staff/purchase-requests', '/staff/purchase-requests/create'] as $url) {
            $this->actingAs($employee)->get($url)->assertOk();
        }
    }
}
