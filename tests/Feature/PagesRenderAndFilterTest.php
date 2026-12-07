<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesRenderAndFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_landing_and_public_tracking_render_with_seeded_data(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Your Cargo,')
            ->assertSee('SASKEH');

        $this->get('/track?shipment_number=SKH-2026-1001')
            ->assertOk()
            ->assertSee('SKH-2026-1001')
            ->assertSee('Chronological Tracking Timeline');
    }

    public function test_all_authenticated_dashboards_and_management_pages_render(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $operator = User::where('role', 'operator')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Admin Control Tower')
            ->assertSee('Total Carriers')
            ->assertSee('Avg Delay')
            ->assertSee('Shipments by Period')
            ->assertSee('Exception Statistics')
            ->assertSee('Recent Exceptions');
        $this->actingAs($admin)->get('/carriers')->assertOk();
        $this->actingAs($admin)->get('/carriers/1')->assertOk()->assertSee('Maersk Line');
        $this->actingAs($admin)->get('/locations')->assertOk();
        $this->actingAs($admin)->get('/users')->assertOk();
        $this->actingAs($admin)->get('/audit-logs')->assertOk();

        $this->actingAs($operator)->get('/operator/dashboard')->assertOk()->assertSee('Logistics Operator Workspace');
        $this->actingAs($operator)->get('/shipments?delayed=1&sort_by=delay_hours&sort_dir=desc')->assertOk()->assertSee('SKH-2026-1002');
        $this->actingAs($operator)->get('/shipments?search=Maersk')->assertOk()->assertSee('SKH-2026-1001');
        $this->actingAs($operator)->get('/shipments?search=Rotterdam')->assertOk()->assertSee('SKH-2026-1001');
        $this->actingAs($operator)->get('/shipments?search=Elena')->assertOk()->assertSee('SKH-2026-1001');
        $this->actingAs($operator)->get('/shipments/1')->assertOk()->assertSee('Threshold');
        $this->actingAs($operator)->get('/tracking?shipment_number=SKH-2026-1002')->assertOk();
        $this->actingAs($operator)->get('/map')
            ->assertOk()
            ->assertSee('MV SASKEH SENTOSA (DEMO)');
        $this->actingAs($operator)->get('/exceptions')->assertOk();

        $this->actingAs($customer)->get('/customer/dashboard')->assertOk()->assertSee('My Cargo Portal');
        $this->actingAs($customer)->get('/carriers/1')->assertForbidden();
        $this->actingAs($customer)->get('/notifications')->assertOk();
    }
}
