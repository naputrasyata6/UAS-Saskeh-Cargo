<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Database\Seeders\InternationalPortsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternationalPortsMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_international_ports_seeder_populates_exact_regional_counts_and_valid_coordinates(): void
    {
        $this->seed(InternationalPortsSeeder::class);

        $expected = [
            'Asia' => 25,
            'Europe' => 20,
            'Middle East' => 12,
            'North America' => 15,
            'South America' => 10,
            'Africa' => 12,
            'Australia' => 8,
        ];

        $this->assertSame(102, Location::where('type', 'Port')->count());

        foreach ($expected as $region => $count) {
            $this->assertSame(
                $count,
                Location::where('type', 'Port')->where('region', $region)->count(),
                "Expected {$count} ports in {$region}"
            );
        }

        // Verify valid real-world coordinate bounds for every seeded port
        $ports = Location::where('type', 'Port')->get();
        foreach ($ports as $port) {
            $this->assertGreaterThanOrEqual(-90, $port->latitude);
            $this->assertLessThanOrEqual(90, $port->latitude);
            $this->assertGreaterThanOrEqual(-180, $port->longitude);
            $this->assertLessThanOrEqual(180, $port->longitude);
            $this->assertNotEmpty($port->name);
            $this->assertNotEmpty($port->country);
        }
    }

    public function test_map_page_and_port_filter_endpoint_return_clustered_ports_by_region_country_and_search(): void
    {
        $this->seed();
        $operator = User::where('role', 'operator')->firstOrFail();

        $this->actingAs($operator)->get('/map')
            ->assertOk()
            ->assertSee('International Ports Network (102 World Ports)')
            ->assertSee('Asia (25)')
            ->assertSee('Europe (20)')
            ->assertSee('Middle East (12)')
            ->assertSee('North America (15)')
            ->assertSee('South America (10)')
            ->assertSee('Africa (12)')
            ->assertSee('Australia (8)')
            ->assertSee('leaflet.markercluster.js');

        // Filter by region
        $this->actingAs($operator)->getJson('/map/ports?region=Africa')
            ->assertOk()
            ->assertJsonPath('data.total_matched', 12);

        // Filter by country
        $this->actingAs($operator)->getJson('/map/ports?country=Indonesia')
            ->assertOk()
            ->assertJsonPath('data.total_matched', 5);

        // Search by UN/LOCODE or port name
        $this->actingAs($operator)->getJson('/map/ports?search=ZADUR')
            ->assertOk()
            ->assertJsonPath('data.total_matched', 1)
            ->assertJsonPath('data.ports.0.name', 'Port of Durban');
    }
}
