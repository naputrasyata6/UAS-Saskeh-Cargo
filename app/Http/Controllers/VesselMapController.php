<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\Vessel;
use App\Services\Ais\AisService;
use App\Services\CargoSimulationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VesselMapController extends Controller
{
    public function __construct(
        protected AisService $aisService,
        protected CargoSimulationService $simulationService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $filters = $request->only([
            'search',
            'vessel_type',
            'region',
            'data_source',
            'movement',
            'include_demo',
        ]);

        $mapData = $this->aisService->getMapData($filters, $user);

        // Authorized SASKEH CARGO shipments (strictly linked to vessel only when valid vessel_id exists)
        $shipmentQuery = Shipment::with([
            'carrier',
            'vessel',
            'origin',
            'destination',
            'trackingEvents',
            'latestTrackingEvent',
        ]);

        if ($user->isCustomer()) {
            $shipmentQuery->where('customer_id', $user->id);
        }

        if ($request->filled('status')) {
            $shipmentQuery->where('current_status', $request->input('status'));
        }

        $shipments = $shipmentQuery->orderByDesc('updated_at')->get();

        $mapRoutes = $shipments->map(function (Shipment $s) {
            $latest = $s->latestTrackingEvent;
            $waypoints = $s->trackingEvents
                ->filter(fn ($ev) => $ev->latitude !== null && $ev->longitude !== null)
                ->map(fn ($ev) => [
                    'status' => $ev->status,
                    'location' => $ev->location_name,
                    'lat' => (float) $ev->latitude,
                    'lng' => (float) $ev->longitude,
                    'time' => $ev->event_time?->format('Y-m-d H:i'),
                    'description' => $ev->description,
                    'is_exception' => (bool) $ev->is_exception,
                ])
                ->values();

            $vessel = $s->vessel;

            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'status' => $s->current_status,
                'transport_mode' => $s->transport_mode,
                'carrier' => $s->carrier?->name,
                'cargo_type' => $s->cargo_type,
                'is_delayed' => (bool) $s->is_delayed,
                'delay_hours' => $s->delay_hours,
                'eta' => $s->estimated_arrival?->format('M d, Y H:i'),
                'vessel_id' => $vessel?->id,
                'vessel' => $vessel ? [
                    'id' => $vessel->id,
                    'name' => $vessel->name,
                    'mmsi' => $vessel->mmsi,
                    'imo' => $vessel->imo,
                    'lat' => $vessel->latitude,
                    'lng' => $vessel->longitude,
                    'speed' => $vessel->speed_knots,
                    'course' => $vessel->course,
                    'freshness' => $vessel->freshnessStatus(),
                    'last_ais_at' => $vessel->last_ais_at?->format('M d, Y H:i'),
                ] : null,
                'origin' => [
                    'name' => $s->origin->name,
                    'city' => $s->origin->city,
                    'country' => $s->origin->country,
                    'lat' => (float) $s->origin->latitude,
                    'lng' => (float) $s->origin->longitude,
                ],
                'destination' => [
                    'name' => $s->destination->name,
                    'city' => $s->destination->city,
                    'country' => $s->destination->country,
                    'lat' => (float) $s->destination->latitude,
                    'lng' => (float) $s->destination->longitude,
                ],
                'current' => [
                    'name' => $latest?->location_name ?? $s->origin->name,
                    'lat' => (float) ($latest?->latitude ?? $s->origin->latitude),
                    'lng' => (float) ($latest?->longitude ?? $s->origin->longitude),
                    'status' => $latest?->status ?? $s->current_status,
                    'time' => $latest?->event_time?->format('M d, H:i'),
                ],
                'waypoints' => $waypoints,
                'timeline' => $s->trackingEvents->sortByDesc('event_time')->take(5)->map(fn ($ev) => [
                    'status' => $ev->status,
                    'location' => $ev->location_name,
                    'time' => $ev->event_time?->format('M d, H:i'),
                    'description' => $ev->description,
                    'is_exception' => (bool) $ev->is_exception,
                ])->values(),
                'detail_url' => route('shipments.show', $s),
            ];
        })->values();

        $portsQuery = Location::where('type', 'Port');
        $allPorts = (clone $portsQuery)->orderBy('region')->orderBy('country')->orderBy('city')->get();

        $ports = $allPorts->map(fn (Location $loc) => [
            'id' => $loc->id,
            'name' => $loc->name,
            'code' => $loc->code,
            'type' => $loc->type,
            'city' => $loc->city,
            'country' => $loc->country,
            'region' => $loc->region ?? 'Other',
            'address' => $loc->address,
            'lat' => (float) $loc->latitude,
            'lng' => (float) $loc->longitude,
        ])->values();

        $portRegionOrder = ['Asia', 'Europe', 'Middle East', 'North America', 'South America', 'Africa', 'Australia'];
        $rawRegionCounts = $allPorts->groupBy(fn (Location $l) => $l->region ?? 'Other')->map->count()->toArray();
        $portStatsByRegion = [];
        foreach ($portRegionOrder as $reg) {
            if (isset($rawRegionCounts[$reg])) {
                $portStatsByRegion[$reg] = $rawRegionCounts[$reg];
            }
        }
        foreach ($rawRegionCounts as $reg => $cnt) {
            if (!isset($portStatsByRegion[$reg])) {
                $portStatsByRegion[$reg] = $cnt;
            }
        }

        $portCountries = $allPorts->pluck('country')->unique()->sort()->values();
        $portCountriesByRegion = $allPorts
            ->groupBy(fn (Location $l) => $l->region ?? 'Other')
            ->map(fn ($items) => $items->pluck('country')->unique()->sort()->values())
            ->toArray();

        $vesselTypes = ['Cargo Ship', 'Container Ship', 'General Cargo', 'Tanker'];
        $regions = [
            'Southeast Asia',
            'East Asia',
            'Middle East & Red Sea',
            'Europe & Mediterranean',
            'Americas',
            'Oceania',
            'Global High Seas',
        ];

        return view('map.index', [
            'vesselsData' => $mapData,
            'shipments' => $shipments,
            'mapRoutes' => $mapRoutes,
            'ports' => $ports,
            'portStatsByRegion' => $portStatsByRegion,
            'portRegions' => array_keys($portStatsByRegion),
            'portCountries' => $portCountries,
            'portCountriesByRegion' => $portCountriesByRegion,
            'vesselTypes' => $vesselTypes,
            'regions' => $regions,
            'filters' => $filters,
            'simulationScenarios' => CargoSimulationService::SCENARIOS,
        ]);
    }

    public function simulationData(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $scenario = (string) $request->query('scenario', 'normal');
        $payload = $this->simulationService->buildSimulation($shipment, $scenario);

        return response()->json([
            'success' => true,
            'data' => $payload,
        ], 200);
    }

    public function portsData(Request $request): JsonResponse
    {
        $query = Location::where('type', 'Port');

        if ($request->filled('region') && $request->input('region') !== 'all') {
            $query->where('region', $request->input('region'));
        }

        if ($request->filled('country') && $request->input('country') !== 'all') {
            $query->where('country', $request->input('country'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%");
            });
        }

        $ports = $query->orderBy('region')->orderBy('country')->orderBy('city')->get()
            ->map(fn (Location $loc) => [
                'id' => $loc->id,
                'name' => $loc->name,
                'code' => $loc->code,
                'type' => $loc->type,
                'city' => $loc->city,
                'country' => $loc->country,
                'region' => $loc->region ?? 'Other',
                'address' => $loc->address,
                'lat' => (float) $loc->latitude,
                'lng' => (float) $loc->longitude,
            ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'ports' => $ports,
                'total_matched' => $ports->count(),
            ],
        ], 200);
    }

    public function vesselsData(Request $request): JsonResponse
    {
        $filters = $request->only([
            'search',
            'vessel_type',
            'region',
            'data_source',
            'movement',
            'include_demo',
        ]);

        $data = $this->aisService->getMapData($filters, Auth::user());

        return response()->json([
            'success' => true,
            'data' => $data,
        ], 200);
    }

    public function show(Vessel $vessel): View
    {
        $user = Auth::user();
        $vessel->load([
            'recentPositions' => fn ($q) => $q->limit(50),
            'positions',
            'shipments' => function ($q) use ($user) {
                $q->with(['carrier', 'origin', 'destination', 'trackingEvents']);
                if ($user->isCustomer()) {
                    $q->where('customer_id', $user->id);
                }
            },
        ]);

        $serialized = $this->aisService->serializeVessel($vessel, null, $user);

        return view('map.vessel-show', [
            'vessel' => $vessel,
            'vesselData' => $serialized,
            'positions' => $vessel->recentPositions,
            'shipments' => $vessel->shipments,
        ]);
    }

    public function sync(Request $request): JsonResponse|RedirectResponse
    {
        $provider = $request->input('provider');
        $result = $this->aisService->sync($provider ?: null);

        if ($request->expectsJson()) {
            return response()->json($result, $result['success'] ? 200 : 503);
        }

        if ($result['success']) {
            return redirect()->route('map.index')->with('success', $result['message']);
        }

        return redirect()->route('map.index')->with('error', $result['message']);
    }
}
