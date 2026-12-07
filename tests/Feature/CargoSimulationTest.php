<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use App\Models\Vessel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CargoSimulationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_map_page_renders_simulation_studio_controls_and_scenarios(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();

        $this->actingAs($operator)->get('/map')
            ->assertOk()
            ->assertSee('Cargo Shipment Simulation')
            ->assertSee('Play Simulation')
            ->assertSee('Pause')
            ->assertSee('Resume')
            ->assertSee('Reset')
            ->assertSee('Stop Simulation')
            ->assertSee('1x Normal')
            ->assertSee('2x Fast')
            ->assertSee('5x Faster')
            ->assertSee('10x Very Fast')
            ->assertSee('Normal Delivery')
            ->assertSee('Weather Delay')
            ->assertSee('Port Congestion')
            ->assertSee('Customs Hold')
            ->assertDontSee('AIS Feed Status')
            ->assertDontSee('Provider: AISSTREAM')
            ->assertDontSee('Sync AIS Feed');
    }

    public function test_simulation_endpoint_builds_corridor_route_and_applies_eta_delay_rules_without_mutating_db(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $shipment = Shipment::where('shipment_number', 'SKH-2026-1001')->firstOrFail();
        $originalStatus = $shipment->current_status;
        $originalEta = $shipment->estimated_arrival?->toIso8601String();
        $originalVesselLat = $shipment->vessel?->latitude;

        // 1. Normal Delivery along Singapore -> Colombo -> Jebel Ali -> Port Said -> Algeciras -> Rotterdam
        $normal = $this->actingAs($operator)->getJson("/map/simulation/{$shipment->id}?scenario=normal");
        $normal->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.simulation_mode', true)
            ->assertJsonPath('data.shipment.shipment_number', 'SKH-2026-1001')
            ->assertJsonPath('data.scenario.is_delayed', false)
            ->assertJsonPath('data.scenario.delay_hours', 0);

        $routeLabels = collect($normal->json('data.route_points'))->pluck('label')->implode(' | ');
        $this->assertStringContainsString('Colombo', $routeLabels);
        $this->assertStringContainsString('Jebel Ali', $routeLabels);
        $this->assertStringContainsString('Rotterdam', $routeLabels);

        $timelineStatuses = collect($normal->json('data.timeline_stages'))->pluck('status')->all();
        $this->assertContains('CREATED', $timelineStatuses);
        $this->assertContains('BOOKED', $timelineStatuses);
        $this->assertContains('PICKED_UP', $timelineStatuses);
        $this->assertContains('IN_TRANSIT', $timelineStatuses);
        $this->assertContains('DELIVERED', $timelineStatuses);

        // 2. Customs Hold (+30h -> HIGH severity per EtaService rules)
        $customs = $this->actingAs($operator)->getJson("/map/simulation/{$shipment->id}?scenario=customs_hold");
        $customs->assertOk()
            ->assertJsonPath('data.scenario.is_delayed', true)
            ->assertJsonPath('data.scenario.exception_type', 'CUSTOMS_HOLD')
            ->assertJsonPath('data.scenario.delay_severity', 'HIGH');

        $customsStatuses = collect($customs->json('data.timeline_stages'))->pluck('status')->all();
        $this->assertContains('EXCEPTION', $customsStatuses);

        // 3. Weather Delay (+18h -> MEDIUM or HIGH depending on baseline ETA)
        $weather = $this->actingAs($operator)->getJson("/map/simulation/{$shipment->id}?scenario=weather_delay");
        $weather->assertOk()
            ->assertJsonPath('data.scenario.is_delayed', true)
            ->assertJsonPath('data.scenario.exception_type', 'WEATHER_DELAY');

        // Verify actual DB records were NEVER mutated by simulation
        $shipment->refresh();
        $this->assertSame($originalStatus, $shipment->current_status);
        $this->assertSame($originalEta, $shipment->estimated_arrival?->toIso8601String());
        if ($originalVesselLat !== null) {
            $this->assertSame($originalVesselLat, Vessel::find($shipment->vessel_id)->latitude);
        }
    }

    public function test_simulation_endpoint_enforces_customer_authorization(): void
    {
        $customer1 = User::where('email', 'customer@saskehcargo.com')->firstOrFail();
        $customer2 = User::where('email', 'd.chen@pacific-trade.sg')->firstOrFail();

        $cust1Shipment = Shipment::where('customer_id', $customer1->id)->firstOrFail();

        $this->actingAs($customer1)
            ->getJson("/map/simulation/{$cust1Shipment->id}?scenario=normal")
            ->assertOk();

        $this->actingAs($customer2)
            ->getJson("/map/simulation/{$cust1Shipment->id}?scenario=normal")
            ->assertForbidden();
    }

    public function test_dynamic_transport_mode_segments_cover_sea_land_air_and_multimodal_transitions(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();

        // 1. Single-mode LAND shipment (SKH-2026-1004)
        $landShipment = Shipment::where('shipment_number', 'SKH-2026-1004')->firstOrFail();
        $this->actingAs($operator)->getJson("/map/simulation/{$landShipment->id}")
            ->assertOk()
            ->assertJsonPath('data.initial_transport_mode', 'LAND')
            ->assertJsonPath('data.transport_modes_used.0', 'LAND');

        // 2. Single-mode AIR shipment (SKH-2026-1002)
        $airShipment = Shipment::where('shipment_number', 'SKH-2026-1002')->firstOrFail();
        $this->actingAs($operator)->getJson("/map/simulation/{$airShipment->id}")
            ->assertOk()
            ->assertJsonPath('data.initial_transport_mode', 'AIR')
            ->assertJsonPath('data.transport_modes_used.0', 'AIR');

        // 3. Multimodal SEA -> LAND -> AIR shipment (SKH-2026-1009)
        $multiShipment = Shipment::where('shipment_number', 'SKH-2026-1009')->firstOrFail();
        $res = $this->actingAs($operator)->getJson("/map/simulation/{$multiShipment->id}");
        $res->assertOk()
            ->assertJsonPath('data.initial_transport_mode', 'SEA');

        $modes = $res->json('data.transport_modes_used');
        $this->assertSame(['SEA', 'LAND', 'AIR'], $modes);

        // 4. Explicit per-segment transport_mode recorded via tracking event overrides default
        $this->actingAs($operator)->post(route('shipments.tracking.store', $landShipment), [
            'status' => 'IN_TRANSIT',
            'transport_mode' => 'SEA',
            'location_name' => 'Surabaya Ferry Segment',
            'latitude' => -7.15,
            'longitude' => 112.70,
            'description' => 'Crossed strait via Ro-Ro ferry',
        ])->assertRedirect(route('shipments.show', $landShipment));

        $updatedRes = $this->actingAs($operator)->getJson("/map/simulation/{$landShipment->id}");
        $updatedRes->assertOk();
        $this->assertContains('SEA', $updatedRes->json('data.transport_modes_used'));
        $this->assertContains('LAND', $updatedRes->json('data.transport_modes_used'));
    }
}
