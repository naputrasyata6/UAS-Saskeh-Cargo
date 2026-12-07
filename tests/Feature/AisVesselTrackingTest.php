<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vessel;
use App\Services\Ais\AisService;
use App\Services\Ais\AisStreamClient;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AisVesselTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $customerA;
    protected User $customerB;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operator()->create(['password' => Hash::make('password')]);
        $this->customerA = User::factory()->customer()->create(['password' => Hash::make('password')]);
        $this->customerB = User::factory()->customer()->create(['password' => Hash::make('password')]);

        $this->carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAEU',
            'type' => 'Ocean',
            'status' => 'Active',
        ]);

        $this->origin = Location::create([
            'name' => 'Port of Singapore',
            'code' => 'SGSIN',
            'type' => 'Port',
            'country' => 'Singapore',
            'city' => 'Singapore',
            'latitude' => 1.2644,
            'longitude' => 103.8402,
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

    public function test_aisstream_message_parser_merges_position_and_static_data(): void
    {
        $client = new AisStreamClient();
        $buffer = [];

        $client->parseMessage([
            'MessageType' => 'PositionReport',
            'MetaData' => [
                'MMSI' => 525019300,
                'ShipName' => 'MV GARUDA CARGO',
                'latitude' => 1.215,
                'longitude' => 103.695,
                'time_utc' => '2026-11-27 09:00:00 +0000 UTC',
            ],
            'Message' => [
                'PositionReport' => [
                    'Latitude' => 1.215,
                    'Longitude' => 103.695,
                    'Sog' => 14.8,
                    'Cog' => 295.4,
                    'TrueHeading' => 296,
                    'NavigationalStatus' => 0,
                ],
            ],
        ], $buffer);

        $client->parseMessage([
            'MessageType' => 'ShipStaticData',
            'MetaData' => [
                'MMSI' => 525019300,
                'time_utc' => '2026-11-27 09:01:00 +0000 UTC',
            ],
            'Message' => [
                'ShipStaticData' => [
                    'ImoNumber' => 9412844,
                    'Name' => 'MV GARUDA CARGO',
                    'CallSign' => 'YDBN4',
                    'Type' => 71,
                    'Destination' => 'NLRTM',
                    'MaximumStaticDraught' => 11.4,
                    'Eta' => ['Month' => 12, 'Day' => 5, 'Hour' => 14, 'Minute' => 30],
                    'Dimension' => ['A' => 150, 'B' => 40, 'C' => 16, 'D' => 16],
                ],
            ],
        ], $buffer);

        $this->assertArrayHasKey('525019300', $buffer);
        $vessel = $buffer['525019300'];
        $this->assertSame('MV GARUDA CARGO', $vessel['name']);
        $this->assertSame('9412844', $vessel['imo']);
        $this->assertSame('Container Ship', $vessel['vessel_type']);
        $this->assertSame('Indonesia', $vessel['flag_country']);
        $this->assertSame('Southeast Asia', $vessel['region']);
        $this->assertSame(14.8, $vessel['speed_knots']);
        $this->assertSame('NLRTM', $vessel['destination_port']);
        $this->assertSame(190, $vessel['length']);
        $this->assertSame(32, $vessel['width']);
    }

    public function test_vesselfinder_sync_persists_live_vessels_and_handles_failures_honestly(): void
    {
        config([
            'services.ais.provider' => 'vesselfinder',
            'services.ais.vesselfinder.api_key' => 'secret-vf-key',
        ]);

        Http::fake([
            'https://api.vesselfinder.com/*' => Http::response([
                [
                    'AIS' => [
                        'MMSI' => '563014200',
                        'IMO' => '9778791',
                        'NAME' => 'MAERSK SINGAPORE',
                        'CALLSIGN' => '9V8821',
                        'TYPE' => 71,
                        'LATITUDE' => 1.2500,
                        'LONGITUDE' => 103.8200,
                        'COURSE' => 280.5,
                        'SPEED' => 15.2,
                        'HEADING' => 281,
                        'NAVSTAT' => 0,
                        'DESTINATION' => 'ROTTERDAM',
                        'TSTAMP' => Carbon::now()->subMinutes(5)->toIso8601String(),
                    ],
                    'MASTERDATA' => [
                        'NAME' => 'MAERSK SINGAPORE',
                        'FLAG' => 'Singapore',
                        'TYPE' => 'Container Ship',
                        'IMO' => '9778791',
                    ],
                    'VOYAGE' => [
                        'LAST_PORT' => 'Tanjung Priok',
                        'LOCODE' => 'NLRTM',
                    ],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($this->operator)->postJson('/map/vessels/sync');
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('vessels_upserted', 1);

        $this->assertDatabaseHas('vessels', [
            'mmsi' => '563014200',
            'imo' => '9778791',
            'name' => 'MAERSK SINGAPORE',
            'data_source' => 'live_ais',
            'ais_provider' => 'vesselfinder',
            'origin_port' => 'Tanjung Priok',
            'destination_port' => 'ROTTERDAM',
        ]);
        $this->assertDatabaseCount('vessel_positions', 1);

        // Secret API key must never appear in response payload
        $this->assertStringNotContainsString('secret-vf-key', $res->getContent());

        // Simulate API failure -> must return 503 with honest unavailable status and not invent vessels
        Http::fake([
            'https://api.vesselfinder.com/*' => fn () => throw new ConnectionException('Timed out'),
        ]);

        $failRes = $this->actingAs($this->operator)->postJson('/map/vessels/sync');
        $failRes->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('status', 'unavailable');
        $this->assertDatabaseCount('vessels', 1);
    }

    public function test_marinetraffic_sync_scales_speed_and_handles_rate_limit(): void
    {
        config([
            'services.ais.provider' => 'marinetraffic',
            'services.ais.marinetraffic.api_key' => 'secret-mt-key',
        ]);

        Http::fake([
            'https://services.marinetraffic.com/*' => Http::sequence()
                ->push([
                    [
                        'MMSI' => '244670000',
                        'IMO' => '9500001',
                        'SHIPNAME' => 'NORTH SEA CARRIER',
                        'SHIPTYPE' => 70,
                        'LAT' => '51.9500',
                        'LON' => '4.0500',
                        'SPEED' => '135', // 13.5 knots
                        'COURSE' => '120',
                        'HEADING' => '122',
                        'STATUS' => '0',
                        'DESTINATION' => 'HAMBURG',
                        'LAST_PORT' => 'ROTTERDAM',
                        'TIMESTAMP' => Carbon::now()->subMinutes(2)->toIso8601String(),
                    ],
                ], 200)
                ->push([], 429),
        ]);

        $result = app(AisService::class)->sync('marinetraffic');
        $this->assertTrue($result['success']);
        $this->assertDatabaseHas('vessels', [
            'mmsi' => '244670000',
            'speed_knots' => 13.5,
            'region' => 'Europe & Mediterranean',
        ]);

        $rateLimited = app(AisService::class)->sync('marinetraffic');
        $this->assertFalse($rateLimited['success']);
        $this->assertStringContainsString('429', $rateLimited['message']);
    }

    public function test_stale_and_demo_vessels_are_strictly_separated_from_live_moving_stats(): void
    {
        // 1. Fresh live sailing vessel
        Vessel::create([
            'mmsi' => '563111111',
            'name' => 'LIVE CONTAINER',
            'vessel_type' => 'Container Ship',
            'latitude' => 1.25,
            'longitude' => 103.85,
            'speed_knots' => 15.0,
            'course' => 90,
            'nav_status' => 'Underway Using Engine',
            'region' => 'Southeast Asia',
            'data_source' => 'live_ais',
            'ais_provider' => 'aisstream',
            'last_ais_at' => Carbon::now()->subMinutes(5),
        ]);

        // 2. Stale live vessel (> 30 min old) with speed 14 kn -> must NOT be counted as live sailing
        Vessel::create([
            'mmsi' => '563222222',
            'name' => 'STALE CARGO',
            'vessel_type' => 'General Cargo',
            'latitude' => 1.30,
            'longitude' => 103.90,
            'speed_knots' => 14.0,
            'course' => 180,
            'nav_status' => 'Underway Using Engine',
            'region' => 'Southeast Asia',
            'data_source' => 'live_ais',
            'ais_provider' => 'aisstream',
            'last_ais_at' => Carbon::now()->subHours(2),
        ]);

        // 3. Demonstration vessel -> must NOT inflate live or underway counts
        Vessel::create([
            'mmsi' => '563333333',
            'name' => 'DEMO CARGO',
            'vessel_type' => 'Cargo Ship',
            'latitude' => 51.95,
            'longitude' => 4.04,
            'speed_knots' => 12.0,
            'course' => 45,
            'region' => 'Europe & Mediterranean',
            'data_source' => 'demonstration',
            'ais_provider' => 'reference_sample',
            'last_ais_at' => Carbon::now()->subMinutes(2),
        ]);

        $res = $this->actingAs($this->operator)->getJson('/map/vessels');
        $res->assertOk()
            ->assertJsonPath('data.stats.total_available', 3)
            ->assertJsonPath('data.stats.live_ais_count', 1)
            ->assertJsonPath('data.stats.stale_count', 1)
            ->assertJsonPath('data.stats.demonstration_count', 1)
            ->assertJsonPath('data.stats.underway_count', 1);

        // Search by MMSI & filter by vessel_type
        $this->actingAs($this->operator)->getJson('/map/vessels?search=563222222')
            ->assertOk()
            ->assertJsonCount(1, 'data.vessels')
            ->assertJsonPath('data.vessels.0.freshness', 'stale')
            ->assertJsonPath('data.vessels.0.movement_state', 'Stale Signal');

        $this->actingAs($this->operator)->getJson('/map/vessels?vessel_type=Container+Ship')
            ->assertOk()
            ->assertJsonCount(1, 'data.vessels')
            ->assertJsonPath('data.vessels.0.name', 'LIVE CONTAINER');
    }

    public function test_shipment_vessel_linking_respects_customer_authorization(): void
    {
        $vessel = Vessel::create([
            'mmsi' => '563999888',
            'imo' => '9876543',
            'name' => 'MV VALID CARRIER',
            'vessel_type' => 'Container Ship',
            'latitude' => 12.6,
            'longitude' => 43.3,
            'speed_knots' => 16.0,
            'course' => 310,
            'region' => 'Middle East & Red Sea',
            'data_source' => 'live_ais',
            'ais_provider' => 'aisstream',
            'last_ais_at' => Carbon::now()->subMinutes(4),
        ]);

        $shipmentA = Shipment::create([
            'shipment_number' => 'SKH-CUST-A1',
            'customer_id' => $this->customerA->id,
            'carrier_id' => $this->carrier->id,
            'vessel_id' => $vessel->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Electronics',
            'transport_mode' => 'Sea Freight',
            'total_packages' => 10,
            'total_weight' => 1000,
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(5),
            'estimated_arrival' => now()->addDays(5),
            'current_status' => 'IN_TRANSIT',
        ]);

        $shipmentB = Shipment::create([
            'shipment_number' => 'SKH-CUST-B1',
            'customer_id' => $this->customerB->id,
            'carrier_id' => $this->carrier->id,
            'vessel_id' => $vessel->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Textiles',
            'transport_mode' => 'Sea Freight',
            'total_packages' => 5,
            'total_weight' => 500,
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(5),
            'estimated_arrival' => now()->addDays(5),
            'current_status' => 'IN_TRANSIT',
        ]);

        // Customer A sees own shipment on vessel, NOT Customer B's shipment
        $this->actingAs($this->customerA)
            ->get(route('map.vessels.show', $vessel))
            ->assertOk()
            ->assertSee('MV VALID CARRIER')
            ->assertSee('SKH-CUST-A1')
            ->assertDontSee('SKH-CUST-B1');

        // Customer cannot trigger AIS sync
        $this->actingAs($this->customerA)->postJson('/map/vessels/sync')->assertStatus(403);

        // REST API endpoints work with token and enforce operator role on sync
        $custToken = $this->postJson('/api/login', [
            'email' => $this->customerA->email,
            'password' => 'password',
        ])->json('data.token');

        $this->withToken($custToken)->getJson('/api/vessels')
            ->assertOk()
            ->assertJsonPath('data.vessels.0.linked_shipments_count', 1)
            ->assertJsonPath('data.vessels.0.linked_shipments.0.shipment_number', 'SKH-CUST-A1');

        $this->withToken($custToken)->postJson('/api/vessels/sync')->assertStatus(403);
    }

    public function test_map_and_vessel_pages_render_properly(): void
    {
        $vessel = Vessel::create([
            'mmsi' => '563014200',
            'imo' => '9778791',
            'name' => 'MV SASKEH SENTOSA (DEMO)',
            'vessel_type' => 'Container Ship',
            'latitude' => 12.6,
            'longitude' => 43.33,
            'speed_knots' => 16.4,
            'course' => 324,
            'region' => 'Middle East & Red Sea',
            'data_source' => 'demonstration',
            'ais_provider' => 'reference_sample',
            'last_ais_at' => Carbon::now()->subMinutes(10),
        ]);

        $this->actingAs($this->operator)->get('/map')
            ->assertOk()
            ->assertSee('Real-World Cargo Vessel Tracking')
            ->assertSee('MV SASKEH SENTOSA (DEMO)')
            ->assertSee('View Details');

        $this->actingAs($this->operator)->get(route('map.vessels.show', $vessel))
            ->assertOk()
            ->assertSee($vessel->name)
            ->assertSee($vessel->mmsi);
    }
}
