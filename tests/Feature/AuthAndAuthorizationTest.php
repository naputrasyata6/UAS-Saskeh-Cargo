<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_on_web_and_rejected_on_api(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');

        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/shipments')->assertStatus(401);
    }

    public function test_login_succeeds_with_role_redirect_and_fails_with_wrong_password(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@test.com',
            'password' => Hash::make('secret123'),
        ]);
        $operator = User::factory()->operator()->create([
            'email' => 'operator@test.com',
            'password' => Hash::make('secret123'),
        ]);
        $customer = User::factory()->customer()->create([
            'email' => 'customer@test.com',
            'password' => Hash::make('secret123'),
        ]);

        // Failed login
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Admin login redirect
        $this->post('/login', ['email' => 'admin@test.com', 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->post('/logout')->assertRedirect('/login');

        // Operator login redirect
        $this->post('/login', ['email' => 'operator@test.com', 'password' => 'secret123'])
            ->assertRedirect(route('operator.dashboard'));
        $this->assertAuthenticatedAs($operator);
        $this->post('/logout');

        // Customer login redirect
        $this->post('/login', ['email' => 'customer@test.com', 'password' => 'secret123'])
            ->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_registration_creates_customer_with_hashed_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'New Shipper',
            'email' => 'shipper@example.com',
            'company_name' => 'Shipper Co',
            'phone' => '+628123456',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $user = User::where('email', 'shipper@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('customer', $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_role_based_access_control_is_enforced_on_backend(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->customer()->create();

        // Admin can access admin routes
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/users')->assertOk();
        $this->actingAs($admin)->get('/audit-logs')->assertOk();
        $this->actingAs($admin)->get('/carriers/create')->assertOk();
        $this->actingAs($admin)->get('/locations/create')->assertOk();

        // Operator can access operator dashboard & shipments, but NOT admin-only routes
        $this->actingAs($operator)->get('/operator/dashboard')->assertOk();
        $this->actingAs($operator)->get('/shipments/create')->assertOk();
        $this->actingAs($operator)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($operator)->get('/users')->assertForbidden();
        $this->actingAs($operator)->get('/audit-logs')->assertForbidden();
        $this->actingAs($operator)->get('/carriers/create')->assertForbidden();
        $this->actingAs($operator)->get('/locations/create')->assertForbidden();

        // Customer cannot access admin, operator, or shipment mutation routes
        $this->actingAs($customer)->get('/customer/dashboard')->assertOk();
        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/operator/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/shipments/create')->assertForbidden();
        $this->actingAs($customer)->get('/carriers')->assertForbidden();
        $this->actingAs($customer)->get('/locations')->assertForbidden();
        $this->actingAs($customer)->get('/users')->assertForbidden();
    }
}
