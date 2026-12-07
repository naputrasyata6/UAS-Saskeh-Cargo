<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use Carbon\Carbon;

class CargoSimulationService
{
    public const SCENARIOS = [
        'normal' => [
            'label' => 'Normal Delivery',
            'delay_hours' => 0,
            'exception_type' => null,
            'description' => 'Standard transit along scheduled corridor with no disruptions.',
        ],
        'weather_delay' => [
            'label' => 'Weather Delay',
            'delay_hours' => 18,
            'exception_type' => 'WEATHER_DELAY',
            'description' => 'Adverse weather front forces speed reduction and temporary holding (+18h).',
        ],
        'port_congestion' => [
            'label' => 'Port Congestion',
            'delay_hours' => 12,
            'exception_type' => 'PORT_CONGESTION',
            'description' => 'Terminal queue at approaching hub causes waiting delay (+12h).',
        ],
        'customs_hold' => [
            'label' => 'Customs Hold',
            'delay_hours' => 30,
            'exception_type' => 'CUSTOMS_HOLD',
            'description' => 'Customs inspection hold at destination entry prior to cargo release (+30h).',
        ],
    ];

    public const MODE_LABELS = [
        'SEA' => 'Cargo Ship',
        'LAND' => 'Cargo Truck',
        'AIR' => 'Cargo Airplane',
    ];

    public function __construct(protected EtaService $etaService) {}

    /**
     * Normalize shipment or segment transport_mode into SEA, LAND, or AIR.
     */
    public static function normalizeMode(?string $rawMode, ?string $fallback = 'SEA'): string
    {
        $val = strtoupper(trim((string) $rawMode));
        if (in_array($val, ['SEA', 'SEA FREIGHT', 'OCEAN', 'MARITIME'], true)) {
            return 'SEA';
        }
        if (in_array($val, ['LAND', 'LAND TRANSPORT', 'ROAD', 'RAIL', 'TRUCK'], true)) {
            return 'LAND';
        }
        if (in_array($val, ['AIR', 'AIR FREIGHT', 'FLIGHT'], true)) {
            return 'AIR';
        }

        return in_array($fallback, ['SEA', 'LAND', 'AIR'], true) ? $fallback : 'SEA';
    }

    /**
     * Derive SEA / LAND / AIR from explicit Location types for multimodal segments when no explicit segment mode is stored.
     */
    public static function modeBetweenLocationTypes(?string $fromType, ?string $toType, string $fallback = 'SEA'): string
    {
        $from = strtolower((string) $fromType);
        $to = strtolower((string) $toType);

        if ($from === 'airport' || $to === 'airport') {
            return 'AIR';
        }
        if ($from === 'port' && $to === 'port') {
            return 'SEA';
        }
        if (in_array($from, ['warehouse', 'distribution center'], true)
            || in_array($to, ['warehouse', 'distribution center'], true)) {
            return 'LAND';
        }

        return $fallback;
    }

    /**
     * Build a deterministic, non-mutating simulation payload for a given shipment and scenario.
     * Never modifies actual shipments, tracking_events, or live AIS vessel records.
     */
    public function buildSimulation(Shipment $shipment, string $scenario = 'normal'): array
    {
        $shipment->loadMissing(['carrier', 'vessel', 'origin', 'destination', 'trackingEvents.location', 'exceptions']);

        $scenarioKey = array_key_exists($scenario, self::SCENARIOS) ? $scenario : 'normal';
        $scenarioDef = self::SCENARIOS[$scenarioKey];

        $expectedArrival = $shipment->expected_arrival?->copy() ?? Carbon::now()->addDays(5);
        $baselineEta = ($shipment->estimated_arrival && $shipment->estimated_arrival->gt($expectedArrival))
            ? $shipment->estimated_arrival->copy()
            : $expectedArrival->copy();

        $simulatedEta = $scenarioKey === 'normal'
            ? $expectedArrival->copy()
            : $baselineEta->copy()->max($expectedArrival)->addHours($scenarioDef['delay_hours']);

        $etaEval = $this->etaService->evaluate(
            $expectedArrival,
            $simulatedEta,
            $shipment->delay_threshold_hours > 0 ? $shipment->delay_threshold_hours : null
        );

        $origin = $shipment->origin;
        $destination = $shipment->destination;
        $departureTime = ($shipment->actual_departure ?? $shipment->expected_departure ?? Carbon::now())->copy();

        $routePoints = $this->buildRoutePoints($shipment, $scenarioKey, $scenarioDef, $departureTime, $simulatedEta);
        $totalDistanceKm = $this->computeTotalDistanceKm($routePoints);
        $totalDistanceNm = round($totalDistanceKm * 0.539957, 1);

        $cumKm = 0.0;
        $segments = [];
        foreach ($routePoints as $idx => &$pt) {
            if ($idx > 0) {
                $segKm = $this->haversineKm(
                    $routePoints[$idx - 1]['lat'],
                    $routePoints[$idx - 1]['lng'],
                    $pt['lat'],
                    $pt['lng']
                );
                $cumKm += $segKm;
                $segMode = $routePoints[$idx - 1]['transport_mode'];
                $segments[] = [
                    'from_index' => $idx - 1,
                    'to_index' => $idx,
                    'transport_mode' => $segMode,
                    'vehicle_label' => self::MODE_LABELS[$segMode] ?? 'Cargo Vessel',
                    'from_label' => $routePoints[$idx - 1]['label'],
                    'to_label' => $pt['label'],
                    'distance_km' => round($segKm, 1),
                    'distance_nm' => round($segKm * 0.539957, 1),
                ];
            }
            $pt['distance_km'] = round($cumKm, 1);
            $pt['distance_nm'] = round($cumKm * 0.539957, 1);
            $pt['progress_pct'] = $totalDistanceKm > 0
                ? round(($cumKm / $totalDistanceKm) * 100, 1)
                : ($idx === count($routePoints) - 1 ? 100.0 : 0.0);
        }
        unset($pt);

        $modesUsed = array_values(array_unique(array_column($segments, 'transport_mode')));
        $initialMode = $segments[0]['transport_mode'] ?? self::normalizeMode($shipment->transport_mode);

        $timelineStages = $this->buildTimelineStages($shipment, $routePoints, $scenarioKey, $scenarioDef, $etaEval, $departureTime, $simulatedEta);

        $vesselName = $shipment->vessel
            ? $shipment->vessel->name
            : match ($initialMode) {
                'LAND' => strtoupper(strtok($shipment->carrier?->name ?? 'SASKEH', ' ')) . ' HAULAGE UNIT (SIM)',
                'AIR' => strtoupper(strtok($shipment->carrier?->name ?? 'SASKEH', ' ')) . ' FREIGHTER (SIM)',
                default => 'MV ' . strtoupper(strtok($shipment->carrier?->name ?? 'SASKEH', ' ')) . ' VOYAGER (SIM)',
            };

        return [
            'simulation_mode' => true,
            'disclaimer' => 'SIMULATION MODE — Playback rute dan estimasi posisi untuk visualisasi. Data AIS aktual dan status database shipment tidak diubah.',
            'shipment' => [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'cargo_type' => $shipment->cargo_type,
                'transport_mode' => $shipment->transport_mode,
                'carrier' => $shipment->carrier?->name ?? 'SASKEH Logistics',
                'actual_status' => $shipment->current_status,
                'origin' => [
                    'name' => $origin->name,
                    'code' => $origin->code,
                    'city' => $origin->city,
                    'country' => $origin->country,
                    'type' => $origin->type,
                    'lat' => (float) $origin->latitude,
                    'lng' => (float) $origin->longitude,
                ],
                'destination' => [
                    'name' => $destination->name,
                    'code' => $destination->code,
                    'city' => $destination->city,
                    'country' => $destination->country,
                    'type' => $destination->type,
                    'lat' => (float) $destination->latitude,
                    'lng' => (float) $destination->longitude,
                ],
            ],
            'vessel' => [
                'name' => $vesselName,
                'mmsi' => $shipment->vessel?->mmsi,
                'imo' => $shipment->vessel?->imo,
                'vessel_type' => $shipment->vessel?->vessel_type ?? (self::MODE_LABELS[$initialMode] ?? 'Cargo Ship'),
                'is_linked_vessel' => (bool) $shipment->vessel,
            ],
            'initial_transport_mode' => $initialMode,
            'transport_modes_used' => $modesUsed,
            'segments' => $segments,
            'scenario' => [
                'key' => $scenarioKey,
                'label' => $scenarioDef['label'],
                'exception_type' => $scenarioDef['exception_type'],
                'description' => $scenarioDef['description'],
                'is_delayed' => $etaEval['is_delayed'],
                'delay_hours' => $etaEval['delay_hours'],
                'delay_severity' => $etaEval['delay_severity'],
                'delay_reason' => $etaEval['is_delayed'] ? $scenarioDef['description'] : $etaEval['reason'],
                'expected_arrival' => $expectedArrival->format('M d, Y H:i'),
                'simulated_eta' => $simulatedEta->format('M d, Y H:i'),
                'eta_rules' => $this->etaService->getRules($shipment->delay_threshold_hours > 0 ? $shipment->delay_threshold_hours : null),
            ],
            'total_distance_km' => round($totalDistanceKm, 1),
            'total_distance_nm' => $totalDistanceNm,
            'route_points' => $routePoints,
            'timeline_stages' => $timelineStages,
        ];
    }

    protected function buildRoutePoints(
        Shipment $shipment,
        string $scenarioKey,
        array $scenarioDef,
        Carbon $departureTime,
        Carbon $simulatedEta
    ): array {
        $origin = $shipment->origin;
        $destination = $shipment->destination;
        $isMultimodal = strcasecmp((string) $shipment->transport_mode, 'Multimodal') === 0;
        $defaultMode = $isMultimodal
            ? self::modeBetweenLocationTypes($origin->type, $destination->type, 'SEA')
            : self::normalizeMode($shipment->transport_mode, 'SEA');

        // Explicit tracking events from DB can define per-segment transport_mode (SEA | LAND | AIR)
        $explicitEvents = $shipment->trackingEvents
            ->filter(fn ($ev) => $ev->latitude !== null && $ev->longitude !== null)
            ->values();

        $originEventMode = $explicitEvents->first(fn ($ev) => $this->isNear((float) $ev->latitude, (float) $ev->longitude, (float) $origin->latitude, (float) $origin->longitude) && !empty($ev->transport_mode))?->transport_mode;

        $points = [];
        $corridor = $this->resolveCorridor($origin->code, $destination->code, $shipment->transport_mode);

        // Determine initial segment mode (leaving origin)
        $firstMode = !empty($corridor)
            ? $corridor[0]['leaving_origin_mode']
            : ($originEventMode ? self::normalizeMode($originEventMode, $defaultMode) : $defaultMode);

        $points[] = [
            'lat' => (float) $origin->latitude,
            'lng' => (float) $origin->longitude,
            'label' => $origin->name,
            'code' => $origin->code,
            'location_type' => $origin->type,
            'transport_mode' => $firstMode,
            'vehicle_label' => self::MODE_LABELS[$firstMode],
            'is_checkpoint' => true,
            'pause_ms' => 700,
            'stage_status' => 'PICKED_UP',
            'is_exception' => false,
            'description' => "Cargo loaded for {$firstMode} departure from {$origin->city} ({$origin->code}).",
        ];

        $intermediates = [];

        if (!empty($corridor)) {
            foreach ($corridor as $wp) {
                $wpMode = self::normalizeMode($wp['next_mode'], $defaultMode);
                $intermediates[] = [
                    'lat' => $wp['lat'],
                    'lng' => $wp['lng'],
                    'label' => $wp['label'],
                    'code' => $wp['code'],
                    'location_type' => $wp['type'] ?? 'Hub',
                    'transport_mode' => $wpMode,
                    'vehicle_label' => self::MODE_LABELS[$wpMode],
                    'is_checkpoint' => true,
                    'pause_ms' => 850,
                    'stage_status' => 'IN_TRANSIT',
                    'is_exception' => false,
                    'description' => $wp['description'],
                ];
            }
        } else {
            $prevType = $origin->type;
            $prevMode = $firstMode;

            foreach ($explicitEvents as $ev) {
                $lat = (float) $ev->latitude;
                $lng = (float) $ev->longitude;
                if ($this->isNear($lat, $lng, (float) $origin->latitude, (float) $origin->longitude)) {
                    continue;
                }
                if ($this->isNear($lat, $lng, (float) $destination->latitude, (float) $destination->longitude)) {
                    continue;
                }

                $locType = $ev->location?->type ?? 'Hub';
                $segMode = !empty($ev->transport_mode)
                    ? self::normalizeMode($ev->transport_mode, $prevMode)
                    : ($isMultimodal ? self::modeBetweenLocationTypes($locType, $destination->type, $prevMode) : $defaultMode);

                $intermediates[] = [
                    'lat' => $lat,
                    'lng' => $lng,
                    'label' => $ev->location_name,
                    'code' => $ev->location?->code,
                    'location_type' => $locType,
                    'transport_mode' => $segMode,
                    'vehicle_label' => self::MODE_LABELS[$segMode],
                    'is_checkpoint' => true,
                    'pause_ms' => 850,
                    'stage_status' => $ev->status === 'DELAYED' || $ev->is_exception ? 'DELAYED' : 'IN_TRANSIT',
                    'is_exception' => (bool) $ev->is_exception,
                    'description' => $ev->description,
                ];

                $prevType = $locType;
                $prevMode = $segMode;
            }
        }

        // If no intermediate point exists, insert deterministic midpoint preserving active mode
        if (empty($intermediates)) {
            $intermediates[] = [
                'lat' => round(((float) $origin->latitude + (float) $destination->latitude) / 2, 6),
                'lng' => round(((float) $origin->longitude + (float) $destination->longitude) / 2, 6),
                'label' => 'Mid-Corridor Transit Checkpoint',
                'code' => null,
                'location_type' => 'Corridor',
                'transport_mode' => $firstMode,
                'vehicle_label' => self::MODE_LABELS[$firstMode],
                'is_checkpoint' => true,
                'pause_ms' => 850,
                'stage_status' => 'IN_TRANSIT',
                'is_exception' => false,
                'description' => self::MODE_LABELS[$firstMode] . " in transit toward {$destination->city}.",
            ];
        }

        // Apply simulated disruption checkpoint according to selected delay scenario
        if ($scenarioKey === 'weather_delay') {
            $midIdx = (int) floor(count($intermediates) / 2);
            $intermediates[$midIdx]['stage_status'] = 'DELAYED';
            $intermediates[$midIdx]['is_exception'] = true;
            $intermediates[$midIdx]['pause_ms'] = 1200;
            $intermediates[$midIdx]['description'] = "WEATHER_DELAY: {$scenarioDef['description']}";
        } elseif ($scenarioKey === 'port_congestion') {
            $lastIdx = count($intermediates) - 1;
            $intermediates[$lastIdx]['stage_status'] = 'DELAYED';
            $intermediates[$lastIdx]['is_exception'] = true;
            $intermediates[$lastIdx]['pause_ms'] = 1200;
            $intermediates[$lastIdx]['description'] = "PORT_CONGESTION: {$scenarioDef['description']}";
        }

        foreach ($intermediates as $wp) {
            $points[] = $wp;
        }

        $arrivingMode = $points[count($points) - 1]['transport_mode'] ?? $defaultMode;

        if ($scenarioKey === 'customs_hold') {
            $preLat = round((float) $destination->latitude - 0.03, 6);
            $preLng = round((float) $destination->longitude - 0.03, 6);
            $points[] = [
                'lat' => $preLat,
                'lng' => $preLng,
                'label' => "{$destination->city} Customs Inspection Zone",
                'code' => $destination->code,
                'location_type' => 'Customs',
                'transport_mode' => $arrivingMode,
                'vehicle_label' => self::MODE_LABELS[$arrivingMode],
                'is_checkpoint' => true,
                'pause_ms' => 1300,
                'stage_status' => 'EXCEPTION',
                'is_exception' => true,
                'description' => "CUSTOMS_HOLD: {$scenarioDef['description']}",
            ];
        }

        $points[] = [
            'lat' => (float) $destination->latitude,
            'lng' => (float) $destination->longitude,
            'label' => $destination->name,
            'code' => $destination->code,
            'location_type' => $destination->type,
            'transport_mode' => $arrivingMode,
            'vehicle_label' => self::MODE_LABELS[$arrivingMode],
            'is_checkpoint' => true,
            'pause_ms' => 500,
            'stage_status' => 'DELIVERED',
            'is_exception' => false,
            'description' => self::MODE_LABELS[$arrivingMode] . " arrived at {$destination->name}; cargo discharged & POD completed.",
        ];

        $totalMinutes = max(60, $departureTime->diffInMinutes($simulatedEta));
        $count = count($points);
        foreach ($points as $i => &$pt) {
            $ratio = $count > 1 ? $i / ($count - 1) : 1;
            $pt['sim_time'] = $departureTime->copy()->addMinutes((int) round($totalMinutes * $ratio))->format('M d, Y H:i');
        }
        unset($pt);

        return $points;
    }

    /**
     * Resolve explicit multimodal & single-mode corridors using real DB locations.
     * Every segment explicitly declares SEA, LAND, or AIR — never guessed from lat/lng alone.
     */
    protected function resolveCorridor(?string $originCode, ?string $destCode, ?string $shipmentMode): array
    {
        $pair = strtoupper((string) $originCode) . '->' . strtoupper((string) $destCode);
        $defaultMode = self::normalizeMode($shipmentMode, 'SEA');

        $corridors = [
            // Singapore -> Rotterdam (SEA corridor)
            'SGSIN->NLRTM' => [
                ['code' => 'LKCMB', 'fallback' => [6.9497, 79.8454, 'Port of Colombo', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Maritime transshipment checkpoint at Port of Colombo (SEA).'],
                ['code' => 'AEJEA', 'fallback' => [24.9857, 55.0500, 'Port of Jebel Ali', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Middle East hub call at Port of Jebel Ali (SEA).'],
                ['code' => 'EGPSD', 'fallback' => [31.2367, 32.3397, 'Port Said (Suez Canal)', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Completed Suez Canal northbound convoy (SEA).'],
                ['code' => 'ESALG', 'fallback' => [36.1319, -5.4356, 'Port of Algeciras', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Transited Strait of Gibraltar toward Rotterdam (SEA).'],
            ],
            // Jakarta -> Sydney (SEA corridor)
            'IDJKT->AUSYD' => [
                ['code' => 'IDSRG', 'fallback' => [-6.9502, 110.4227, 'Port of Tanjung Emas', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Sailing east across Java Sea corridor (SEA).'],
                ['code' => 'AUDRW', 'fallback' => [-12.4883, 130.8806, 'Port of Darwin', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Entered Northern Australian waters near Darwin (SEA).'],
                ['code' => 'AUBNE', 'fallback' => [-27.3822, 153.1686, 'Port of Brisbane', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Sailing southbound along Australian East Coast (SEA).'],
            ],
            // Shanghai -> Los Angeles (SEA corridor)
            'CNSHA->USLAX' => [
                ['code' => 'KRPUS', 'fallback' => [35.1028, 129.0403, 'Port of Busan', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'East Asia hub call at Port of Busan (SEA).'],
                ['code' => 'JPYOK', 'fallback' => [35.4437, 139.6503, 'Port of Yokohama', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Trans-Pacific departure off Yokohama (SEA).'],
                ['code' => 'USOAK', 'fallback' => [37.7955, -122.2994, 'Port of Oakland', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'US West Coast approach passing Port of Oakland (SEA).'],
            ],
            // Bandung Dry Port -> Dubai Logistics City (Multimodal: LAND -> SEA -> LAND)
            'IDBDO->AEDXB' => [
                ['code' => 'IDJKT', 'fallback' => [-6.1039, 106.8833, 'Tanjung Priok International Port', 'Port'], 'leaving_origin_mode' => 'LAND', 'next_mode' => 'SEA', 'desc' => 'Inland truck haulage from Bandung Dry Port completed; cargo loaded onto vessel at Tanjung Priok (LAND → SEA).'],
                ['code' => 'SGSIN', 'fallback' => [1.2644, 103.8402, 'Port of Singapore (PSA Terminal)', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'SEA', 'desc' => 'Container ship transshipment at Port of Singapore (SEA).'],
                ['code' => 'AEJEA', 'fallback' => [24.9857, 55.0500, 'Port of Jebel Ali (DP World)', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'LAND', 'desc' => 'Discharged from vessel at Jebel Ali Port; transferred to cargo truck for final warehouse leg (SEA → LAND).'],
            ],
            // Singapore Port -> Tokyo Narita Airport (Multimodal showcase: SEA -> LAND -> AIR)
            'SGSIN->JPNRT' => [
                ['code' => 'IDJKT', 'fallback' => [-6.1039, 106.8833, 'Tanjung Priok International Port', 'Port'], 'leaving_origin_mode' => 'SEA', 'next_mode' => 'LAND', 'desc' => 'Ocean feeder arrived at Tanjung Priok Port; cargo transferred to drayage truck (SEA → LAND).'],
                ['code' => 'IDBDO', 'fallback' => [-6.9536, 107.6974, 'Bandung / West Java Logistics Hub', 'Warehouse'], 'leaving_origin_mode' => 'LAND', 'next_mode' => 'AIR', 'desc' => 'Inland trucking consolidation completed; cargo loaded onto freighter aircraft for international air leg (LAND → AIR).'],
            ],
        ];

        if (!isset($corridors[$pair])) {
            return [];
        }

        $codes = array_column($corridors[$pair], 'code');
        $dbPorts = Location::whereIn('code', $codes)->get()->keyBy('code');

        $resolved = [];
        foreach ($corridors[$pair] as $step) {
            $loc = $dbPorts->get($step['code']);
            $resolved[] = [
                'code' => $step['code'],
                'type' => $loc ? $loc->type : $step['fallback'][3],
                'lat' => $loc ? (float) $loc->latitude : (float) $step['fallback'][0],
                'lng' => $loc ? (float) $loc->longitude : (float) $step['fallback'][1],
                'label' => $loc ? $loc->name : $step['fallback'][2],
                'leaving_origin_mode' => $step['leaving_origin_mode'] ?? $defaultMode,
                'next_mode' => $step['next_mode'] ?? $defaultMode,
                'description' => $step['desc'],
            ];
        }

        return $resolved;
    }

    protected function buildTimelineStages(
        Shipment $shipment,
        array $routePoints,
        string $scenarioKey,
        array $scenarioDef,
        array $etaEval,
        Carbon $departureTime,
        Carbon $simulatedEta
    ): array {
        $origin = $shipment->origin;
        $destination = $shipment->destination;
        $createdTime = $departureTime->copy()->subHours(12);
        $bookedTime = $departureTime->copy()->subHours(6);
        $firstMode = $routePoints[0]['transport_mode'] ?? 'SEA';

        $stages = [
            [
                'status' => 'CREATED',
                'transport_mode' => $firstMode,
                'location' => $origin->name,
                'sim_time' => $createdTime->format('M d, Y H:i'),
                'description' => "Shipment {$shipment->shipment_number} registered in SASKEH CARGO.",
                'trigger_pct' => 0.0,
                'is_exception' => false,
            ],
            [
                'status' => 'BOOKED',
                'transport_mode' => $firstMode,
                'location' => $origin->name,
                'sim_time' => $bookedTime->format('M d, Y H:i'),
                'description' => "Carrier allocation confirmed with {$shipment->carrier?->name}.",
                'trigger_pct' => 0.0,
                'is_exception' => false,
            ],
            [
                'status' => 'PICKED_UP',
                'transport_mode' => $firstMode,
                'location' => $origin->name,
                'sim_time' => $departureTime->format('M d, Y H:i'),
                'description' => "Cargo loaded onto " . (self::MODE_LABELS[$firstMode] ?? 'Cargo Vessel') . " at {$origin->city} ({$origin->code}).",
                'trigger_pct' => 0.0,
                'is_exception' => false,
            ],
        ];

        $lastIdx = count($routePoints) - 1;
        foreach ($routePoints as $idx => $pt) {
            if ($idx === 0 || $idx === $lastIdx) {
                continue;
            }
            $stages[] = [
                'status' => $pt['stage_status'],
                'transport_mode' => $pt['transport_mode'],
                'location' => $pt['label'],
                'sim_time' => $pt['sim_time'],
                'description' => $pt['description'],
                'trigger_pct' => $pt['progress_pct'],
                'is_exception' => (bool) $pt['is_exception'],
            ];
        }

        $finalMode = $routePoints[$lastIdx]['transport_mode'] ?? $firstMode;
        $finalVehicle = self::MODE_LABELS[$finalMode] ?? 'Cargo Vessel';
        $deliveredDesc = $etaEval['is_delayed']
            ? "{$finalVehicle} arrived at {$destination->name} (+{$etaEval['delay_hours']}h {$etaEval['delay_severity']} delay under {$scenarioDef['label']})."
            : "{$finalVehicle} arrived on schedule at {$destination->name}; cargo delivered.";

        $stages[] = [
            'status' => 'DELIVERED',
            'transport_mode' => $finalMode,
            'location' => $destination->name,
            'sim_time' => $simulatedEta->format('M d, Y H:i'),
            'description' => $deliveredDesc,
            'trigger_pct' => 100.0,
            'is_exception' => false,
        ];

        return $stages;
    }

    protected function computeTotalDistanceKm(array $points): float
    {
        $total = 0.0;
        for ($i = 1, $n = count($points); $i < $n; $i++) {
            $total += $this->haversineKm(
                $points[$i - 1]['lat'],
                $points[$i - 1]['lng'],
                $points[$i]['lat'],
                $points[$i]['lng']
            );
        }
        return $total;
    }

    protected function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * atan2(sqrt($a), sqrt(1 - $a));
    }

    protected function isNear(float $lat1, float $lng1, float $lat2, float $lng2): bool
    {
        return abs($lat1 - $lat2) < 0.05 && abs($lng1 - $lng2) < 0.05;
    }
}
