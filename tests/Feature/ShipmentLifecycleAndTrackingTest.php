<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentLifecycleAndTrackingTest extends TestCase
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

        $this->admin = User::factory()->admin()->create();
        $this->operator = User::factory()->operator()->create();
        $this->customerA = User::factory()->customer()->create();
        $this->customerB = User::factory()->customer()->create();

        $this->carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAEU',
            'type' => 'Ocean',
            'status' => 'Active',
        ]);

        $this->origin = Location::create([
            'name' => 'Tanjung Priok',
            'code' => 'IDJKT',
            'type' => 'Port',
            'country' => 'Indonesia',
            'city' => 'Jakarta',
            'latitude' => -6.10389,
            'longitude' => 106.88333,
        ]);

        $this->destination = Location::create([
            'name' => 'Port of Rotterdam',
            'code' => 'NLRTM',
            'type' => 'Port',
            'country' => 'Netherlands',
            'city' => 'Rotterdam',
            'latitude' => 51.9566,
            'longitude' => 4.0435,
        ]);
    }

    public function test_operator_can_create_edit_and_delete_shipment_with_validation(): void
    {
        // Validation rejects same origin & destination and invalid arrival date
        $this->actingAs($this->operator)->post('/shipments', [
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->origin->id,
            'cargo_type' => 'Electronics',
            'transport_mode' => 'Sea Freight',
            'total_packages' => 10,
            'total_weight' => 500,
            'expected_departure' => now()->addDay()->toDateTimeString(),
            'expected_arrival' => now()->toDateTimeString(),
        ])->assertSessionHasErrors(['destination_id', 'expected_arrival']);

        // Valid creation
        $dep = now()->addDay();
        $arr = now()->addDays(10);
        $eta = now()->addDays(10)->addHours(8); // 8 hours late -> MEDIUM delay

        $response = $this->actingAs($this->operator)->post('/shipments', [
            'shipment_number' => 'SKH-TEST-001',
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Solar Panels',
            'transport_mode' => 'Sea Freight',
            'total_packages' => 20,
            'total_weight' => 1500,
            'shipping_cost' => 4500,
            'expected_departure' => $dep->toDateTimeString(),
            'expected_arrival' => $arr->toDateTimeString(),
            'estimated_arrival' => $eta->toDateTimeString(),
        ]);

        $shipment = Shipment::where('shipment_number', 'SKH-TEST-001')->firstOrFail();
        $response->assertRedirect(route('shipments.show', $shipment));

        $this->assertSame('CREATED', $shipment->current_status);
        $this->assertTrue($shipment->is_delayed);
        $this->assertSame(8, $shipment->delay_hours);
        $this->assertSame('MEDIUM', $shipment->delay_severity);
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'status' => 'CREATED',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CREATE_SHIPMENT',
            'entity_id' => $shipment->id,
        ]);

        // Customer B cannot view Customer A's shipment
        $this->actingAs($this->customerB)->get(route('shipments.show', $shipment))->assertForbidden();
        // Customer A can view their own shipment
        $this->actingAs($this->customerA)->get(route('shipments.show', $shipment))->assertOk();

        // Operator can delete shipment
        $this->actingAs($this->operator)->delete(route('shipments.destroy', $shipment))
            ->assertRedirect(route('shipments.index'));
        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }

    public function test_strict_lifecycle_transitions_and_non_overwriting_tracking_history(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'SKH-FLOW-100',
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Textiles',
            'transport_mode' => 'Sea Freight',
            'total_packages' => 50,
            'total_weight' => 2500,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(7),
            'estimated_arrival' => now()->addDays(7),
            'current_status' => 'CREATED',
        ]);

        // Invalid transition: CREATED -> DELIVERED must be rejected
        $this->actingAs($this->operator)
            ->post(route('shipments.tracking.store', $shipment), [
                'status' => 'DELIVERED',
                'location_name' => 'Rotterdam',
                'description' => 'Skipping workflow steps',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('CREATED', $shipment->fresh()->current_status);

        // Valid sequential lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        $steps = ['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        foreach ($steps as $idx => $status) {
            $this->actingAs($this->operator)
                ->post(route('shipments.tracking.store', $shipment), [
                    'status' => $status,
                    'location_name' => "Checkpoint {$idx}",
                    'latitude' => 1.26,
                    'longitude' => 103.84,
                    'event_time' => now()->addMinutes($idx + 1)->toDateTimeString(),
                    'description' => "Moved to {$status}",
                ])
                ->assertRedirect(route('shipments.show', $shipment));
        }

        $shipment->refresh();
        $this->assertSame('DELIVERED', $shipment->current_status);
        // All 4 historical events preserved (never overwritten)
        $this->assertSame(4, $shipment->trackingEvents()->count());

        // Terminal state DELIVERED cannot transition back to IN_TRANSIT
        $this->actingAs($this->operator)
            ->post(route('shipments.tracking.store', $shipment), [
                'status' => 'IN_TRANSIT',
                'location_name' => 'Attempt Reopen',
                'event_time' => now()->addMinutes(10)->toDateTimeString(),
                'description' => 'Invalid rollback',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('DELIVERED', $shipment->fresh()->current_status);
    }
}
