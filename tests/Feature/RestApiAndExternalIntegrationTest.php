<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RestApiAndExternalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customerA;
    protected User $customerB;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['password' => Hash::make('password')]);
        $this->operator = User::factory()->operator()->create(['password' => Hash::make('password')]);
        $this->customerA = User::factory()->customer()->create(['password' => Hash::make('password')]);
        $this->customerB = User::factory()->customer()->create(['password' => Hash::make('password')]);

        $this->carrier = Carrier::create(['name' => 'DHL', 'code' => 'DHLGF', 'type' => 'Air', 'status' => 'Active']);
        $this->origin = Location::create([
            'name' => 'Jakarta', 'code' => 'IDJKT', 'type' => 'Airport',
            'country' => 'Indonesia', 'city' => 'Jakarta', 'latitude' => -6.12, 'longitude' => 106.65,
        ]);
        $this->destination = Location::create([
            'name' => 'Frankfurt', 'code' => 'DEFRA', 'type' => 'Airport',
            'country' => 'Germany', 'city' => 'Frankfurt', 'latitude' => 50.03, 'longitude' => 8.54,
        ]);
    }

    public function test_api_authentication_shipment_crud_exceptions_and_authorization(): void
    {
        // Register via API
        $reg = $this->postJson('/api/register', [
            'name' => 'API Customer',
            'email' => 'apicust@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $reg->assertStatus(201)->assertJsonPath('data.user.role', 'customer');

        // Login as Operator via API
        $loginOp = $this->postJson('/api/login', [
            'email' => $this->operator->email,
            'password' => 'password',
        ]);
        $loginOp->assertStatus(200);
        $opToken = $loginOp->json('data.token');

        // Login as Customer A & B via API
        $custAToken = $this->postJson('/api/login', [
            'email' => $this->customerA->email,
            'password' => 'password',
        ])->json('data.token');

        $custBToken = $this->postJson('/api/login', [
            'email' => $this->customerB->email,
            'password' => 'password',
        ])->json('data.token');

        // Customer cannot create shipment via API (403)
        $this->withToken($custAToken)->postJson('/api/shipments', [
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Chips',
            'total_packages' => 5,
            'total_weight' => 100,
            'expected_departure' => now()->toIso8601String(),
            'expected_arrival' => now()->addDays(2)->toIso8601String(),
        ])->assertStatus(403);

        // Operator creates shipment via API (201)
        $created = $this->withToken($opToken)->postJson('/api/shipments', [
            'shipment_number' => 'SKH-API-777',
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Medical Supplies',
            'transport_mode' => 'Air Freight',
            'total_packages' => 12,
            'total_weight' => 300,
            'expected_departure' => now()->toIso8601String(),
            'expected_arrival' => now()->addDays(2)->toIso8601String(),
            'estimated_arrival' => now()->addDays(4)->toIso8601String(), // 48h late -> HIGH
        ]);
        $created->assertStatus(201)
            ->assertJsonPath('data.current_status', 'CREATED')
            ->assertJsonPath('data.is_delayed', true)
            ->assertJsonPath('data.delay_severity', 'HIGH');

        $shipmentId = $created->json('data.id');

        // Customer A sees own shipment; Customer B gets 403
        $this->withToken($custAToken)->getJson("/api/shipments/{$shipmentId}")->assertStatus(200);
        $this->withToken($custBToken)->getJson("/api/shipments/{$shipmentId}")->assertStatus(403);

        // Invalid transition via API -> 422
        $this->withToken($opToken)->postJson("/api/shipments/{$shipmentId}/tracking", [
            'status' => 'DELIVERED',
            'location_name' => 'Frankfurt',
            'description' => 'Invalid skip',
        ])->assertStatus(422);

        // Valid tracking transition CREATED -> BOOKED -> PICKED_UP
        $this->withToken($opToken)->postJson("/api/shipments/{$shipmentId}/tracking", [
            'status' => 'BOOKED',
            'location_name' => 'Jakarta',
            'description' => 'Booked on flight',
        ])->assertStatus(201);

        // Log & resolve exception via API
        $exRes = $this->withToken($opToken)->postJson("/api/shipments/{$shipmentId}/exceptions", [
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'notes' => 'Missing airway bill annex.',
        ]);
        $exRes->assertStatus(201)->assertJsonPath('data.status', 'OPEN');
        $exId = $exRes->json('data.id');

        $this->withToken($opToken)->patchJson("/api/exceptions/{$exId}", [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Annex submitted and cleared.',
        ])->assertStatus(200)->assertJsonPath('data.status', 'RESOLVED');

        // Dashboard API returns real role-scoped analytics
        $this->withToken($opToken)->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_shipments', 1)
            ->assertJsonPath('data.total_carriers', 1)
            ->assertJsonStructure([
                'data' => [
                    'total_shipments',
                    'in_transit_count',
                    'delivered_count',
                    'delayed_count',
                    'open_exceptions_count',
                    'total_carriers',
                    'on_time_rate',
                    'avg_delay_hours',
                    'status_counts',
                    'exception_stats',
                ],
            ]);

        $this->withToken($custBToken)->getJson('/api/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.total_shipments', 0);

        // Logout revokes token
        $this->withToken($opToken)->postJson('/api/logout')->assertStatus(200);
        $this->withToken($opToken)->getJson('/api/user')->assertStatus(401);
    }

    public function test_external_weather_and_geocoding_api_success(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 28.4,
                    'relative_humidity_2m' => 75,
                    'weather_code' => 0,
                    'wind_speed_10m' => 12.2,
                ],
            ], 200),
            'https://nominatim.openstreetmap.org/*' => Http::response([
                [
                    'display_name' => 'Jakarta, Indonesia',
                    'lat' => '-6.1753924',
                    'lon' => '106.8271528',
                    'address' => ['city' => 'Jakarta', 'country' => 'Indonesia'],
                ],
            ], 200),
        ]);

        $this->getJson('/api/weather?lat=-6.17&lng=106.82')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_live', true)
            ->assertJsonPath('data.temperature', 28.4);

        $this->getJson('/api/geocode?q=Jakarta')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('results.0.country', 'Indonesia');
    }

    public function test_external_weather_and_geocoding_api_failure_handling(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => fn () => throw new ConnectionException('Timed out'),
            'https://nominatim.openstreetmap.org/*' => Http::response([], 503),
        ]);

        $this->getJson('/api/weather?lat=1.26&lng=103.84')
            ->assertStatus(200)
            ->assertJsonPath('data.is_live', false)
            ->assertJsonPath('data.status', 'unavailable');

        $this->getJson('/api/geocode?q=Rotterdam')
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }
}
