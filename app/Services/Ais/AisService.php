<?php

namespace App\Services\Ais;

use App\Models\AisSyncLog;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselPosition;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AisService
{
    public function __construct(
        protected AisStreamClient $aisStreamClient,
        protected VesselFinderClient $vesselFinderClient,
        protected MarineTrafficClient $marineTrafficClient
    ) {}

    public function activeProvider(): string
    {
        return strtolower((string) config('services.ais.provider', 'aisstream'));
    }

    public function isProviderConfigured(?string $provider = null): bool
    {
        $provider = strtolower($provider ?? $this->activeProvider());

        return match ($provider) {
            'vesselfinder' => $this->vesselFinderClient->isConfigured(),
            'marinetraffic' => $this->marineTrafficClient->isConfigured(),
            default => $this->aisStreamClient->isConfigured(),
        };
    }

    /**
     * Synchronize real AIS vessel positions from the configured provider and persist them.
     * Never invents random coordinates when an API is unconfigured or fails.
     */
    public function sync(?string $provider = null, array $options = []): array
    {
        $provider = strtolower($provider ?? $this->activeProvider());
        $mmsiFilter = $options['mmsi'] ?? [];

        if (!$this->isProviderConfigured($provider)) {
            $message = "AIS provider '{$provider}' is not configured (missing API key in .env). Live AIS vessel data is temporarily unavailable.";
            AisSyncLog::create([
                'provider' => $provider,
                'status' => 'unconfigured',
                'vessels_received' => 0,
                'vessels_upserted' => 0,
                'message' => $message,
                'synced_at' => Carbon::now(),
            ]);

            return [
                'success' => false,
                'status' => 'unconfigured',
                'provider' => $provider,
                'vessels_received' => 0,
                'vessels_upserted' => 0,
                'message' => $message,
            ];
        }

        $result = match ($provider) {
            'vesselfinder' => $this->vesselFinderClient->fetchVessels($mmsiFilter, $options['imo'] ?? []),
            'marinetraffic' => $this->marineTrafficClient->fetchVessels($mmsiFilter),
            default => $this->aisStreamClient->fetchVessels(
                $mmsiFilter,
                $options['duration'] ?? null,
                $options['limit'] ?? 150
            ),
        };

        if (!$result['success']) {
            AisSyncLog::create([
                'provider' => $provider,
                'status' => 'failed',
                'vessels_received' => 0,
                'vessels_upserted' => 0,
                'message' => $result['error'] ?? 'AIS API sync failed.',
                'synced_at' => Carbon::now(),
            ]);

            return [
                'success' => false,
                'status' => $result['status'] ?? 'unavailable',
                'provider' => $provider,
                'vessels_received' => 0,
                'vessels_upserted' => 0,
                'message' => $result['error'] ?? 'AIS vessel data is temporarily unavailable.',
            ];
        }

        $upserted = 0;
        $vessels = $result['vessels'] ?? [];

        DB::transaction(function () use ($vessels, $provider, &$upserted) {
            foreach ($vessels as $data) {
                $vessel = Vessel::updateOrCreate(
                    ['mmsi' => $data['mmsi']],
                    [
                        'imo' => $data['imo'] ?? null,
                        'name' => $data['name'],
                        'callsign' => $data['callsign'] ?? null,
                        'vessel_type' => $data['vessel_type'] ?? 'Cargo Ship',
                        'ais_type_code' => $data['ais_type_code'] ?? null,
                        'flag_country' => $data['flag_country'] ?? null,
                        'flag_code' => $data['flag_code'] ?? null,
                        'latitude' => $data['latitude'],
                        'longitude' => $data['longitude'],
                        'speed_knots' => $data['speed_knots'] ?? null,
                        'course' => $data['course'] ?? null,
                        'heading' => $data['heading'] ?? null,
                        'nav_status' => $data['nav_status'] ?? null,
                        'ais_nav_status_code' => $data['ais_nav_status_code'] ?? null,
                        'origin_port' => $data['origin_port'] ?? null,
                        'destination_port' => $data['destination_port'] ?? null,
                        'destination_locode' => $data['destination_locode'] ?? null,
                        'eta' => $data['eta'] ?? null,
                        'draught' => $data['draught'] ?? null,
                        'length' => $data['length'] ?? null,
                        'width' => $data['width'] ?? null,
                        'region' => $data['region'] ?? MaritimeHelper::regionFromCoordinates($data['latitude'], $data['longitude']),
                        'data_source' => 'live_ais',
                        'ais_provider' => $provider,
                        'last_ais_at' => $data['last_ais_at'] ?? Carbon::now(),
                        'raw_payload' => $data['raw_payload'] ?? null,
                    ]
                );

                // Append position history breadcrumb if coordinates changed or latest breadcrumb is > 5 mins old
                $latestPos = $vessel->recentPositions()->first();
                $recordedAt = $data['last_ais_at'] ?? Carbon::now();
                $shouldLogPosition = !$latestPos
                    || abs($latestPos->latitude - (float) $data['latitude']) > 0.0005
                    || abs($latestPos->longitude - (float) $data['longitude']) > 0.0005
                    || $latestPos->recorded_at->diffInMinutes($recordedAt) >= 5;

                if ($shouldLogPosition) {
                    VesselPosition::create([
                        'vessel_id' => $vessel->id,
                        'latitude' => $data['latitude'],
                        'longitude' => $data['longitude'],
                        'speed_knots' => $data['speed_knots'] ?? null,
                        'course' => $data['course'] ?? null,
                        'heading' => $data['heading'] ?? null,
                        'nav_status' => $data['nav_status'] ?? null,
                        'destination_port' => $data['destination_port'] ?? null,
                        'data_source' => 'live_ais',
                        'ais_provider' => $provider,
                        'recorded_at' => $recordedAt,
                    ]);
                }

                $upserted++;
            }
        });

        $message = "Synced {$upserted} cargo vessels from {$provider}.";
        AisSyncLog::create([
            'provider' => $provider,
            'status' => 'success',
            'vessels_received' => count($vessels),
            'vessels_upserted' => $upserted,
            'message' => $message,
            'meta' => $result['credits'] ?? null,
            'synced_at' => Carbon::now(),
        ]);

        return [
            'success' => true,
            'status' => 'ok',
            'provider' => $provider,
            'vessels_received' => count($vessels),
            'vessels_upserted' => $upserted,
            'message' => $message,
        ];
    }

    /**
     * Query vessels with search & facet filters and return honest dashboard telemetry.
     */
    public function getMapData(array $filters = [], ?User $viewer = null): array
    {
        $staleMinutes = (int) config('services.ais.stale_minutes', 30);
        $staleCutoff = Carbon::now()->subMinutes($staleMinutes);

        $query = Vessel::with(['positions', 'shipments' => function ($q) use ($viewer) {
            $q->with(['origin', 'destination', 'carrier']);
            if ($viewer && $viewer->isCustomer()) {
                $q->where('customer_id', $viewer->id);
            }
        }])->whereNotNull('latitude')->whereNotNull('longitude');

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('mmsi', 'like', "%{$search}%")
                    ->orWhere('imo', 'like', "%{$search}%")
                    ->orWhere('destination_port', 'like', "%{$search}%")
                    ->orWhere('origin_port', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['vessel_type']) && $filters['vessel_type'] !== 'all') {
            $query->where('vessel_type', $filters['vessel_type']);
        }

        if (!empty($filters['region']) && $filters['region'] !== 'all') {
            $query->where('region', $filters['region']);
        }

        if (!empty($filters['data_source']) && $filters['data_source'] !== 'all') {
            $source = $filters['data_source'];
            if ($source === 'stale') {
                $query->where('data_source', 'live_ais')->where(function (Builder $q) use ($staleCutoff) {
                    $q->whereNull('last_ais_at')->orWhere('last_ais_at', '<', $staleCutoff);
                });
            } elseif ($source === 'live_ais') {
                $query->where('data_source', 'live_ais')->where('last_ais_at', '>=', $staleCutoff);
            } else {
                $query->where('data_source', $source);
            }
        }

        if (isset($filters['include_demo']) && !filter_var($filters['include_demo'], FILTER_VALIDATE_BOOLEAN)) {
            $query->where('data_source', '!=', 'demonstration');
        }

        $vessels = $query->orderByDesc('last_ais_at')->get();

        // Optional movement filter applied post-freshness evaluation so stale vessels are never misclassified as sailing
        if (!empty($filters['movement']) && $filters['movement'] !== 'all') {
            $movement = $filters['movement'];
            $vessels = $vessels->filter(function (Vessel $v) use ($movement, $staleMinutes) {
                $state = $v->effectiveMovementState($staleMinutes);
                return match ($movement) {
                    'underway' => $state === 'Underway',
                    'in_port' => $state === 'In Port / Moored',
                    'stale' => $state === 'Stale Signal',
                    default => true,
                };
            })->values();
        }

        $allVessels = Vessel::whereNotNull('latitude')->whereNotNull('longitude')->get();
        $stats = $this->computeStatistics($allVessels, $staleMinutes);
        $health = $this->getApiHealth();

        return [
            'vessels' => $vessels->map(fn (Vessel $v) => $this->serializeVessel($v, $staleMinutes, $viewer))->values(),
            'stats' => $stats,
            'api_health' => $health,
            'filters' => $filters,
        ];
    }

    public function computeStatistics(Collection $vessels, ?int $staleMinutes = null): array
    {
        $staleMinutes = $staleMinutes ?? (int) config('services.ais.stale_minutes', 30);

        $liveFresh = 0;
        $staleCount = 0;
        $historicalCount = 0;
        $demoCount = 0;
        $underwayCount = 0;
        $inPortCount = 0;
        $byRegion = [];
        $byType = [];

        foreach ($vessels as $v) {
            /** @var Vessel $v */
            $freshness = $v->freshnessStatus($staleMinutes);
            $movement = $v->effectiveMovementState($staleMinutes);

            match ($freshness) {
                'live' => $liveFresh++,
                'stale' => $staleCount++,
                'historical' => $historicalCount++,
                'demonstration' => $demoCount++,
                default => null,
            };

            if ($movement === 'Underway') {
                $underwayCount++;
            } elseif ($movement === 'In Port / Moored') {
                $inPortCount++;
            }

            $region = $v->region ?: 'Global High Seas';
            $byRegion[$region] = ($byRegion[$region] ?? 0) + 1;

            $type = $v->vessel_type ?: 'Cargo Ship';
            $byType[$type] = ($byType[$type] ?? 0) + 1;
        }

        arsort($byRegion);
        arsort($byType);

        $latestVessels = $vessels->sortByDesc(fn (Vessel $v) => $v->last_ais_at?->timestamp ?? 0)
            ->take(6)
            ->map(fn (Vessel $v) => [
                'id' => $v->id,
                'name' => $v->name,
                'mmsi' => $v->mmsi,
                'vessel_type' => $v->vessel_type,
                'destination_port' => $v->destination_port,
                'freshness' => $v->freshnessStatus($staleMinutes),
                'movement_state' => $v->effectiveMovementState($staleMinutes),
                'last_ais_at' => $v->last_ais_at?->toIso8601String(),
                'last_ais_human' => $v->last_ais_at?->diffForHumans() ?? 'No AIS timestamp',
            ])->values();

        return [
            'total_available' => $vessels->count(),
            'live_ais_count' => $liveFresh,
            'stale_count' => $staleCount,
            'historical_count' => $historicalCount,
            'demonstration_count' => $demoCount,
            'underway_count' => $underwayCount,
            'in_port_count' => $inPortCount,
            'by_region' => $byRegion,
            'by_type' => $byType,
            'latest_vessels' => $latestVessels,
            'stale_threshold_minutes' => $staleMinutes,
        ];
    }

    public function getApiHealth(): array
    {
        $provider = $this->activeProvider();
        $configured = $this->isProviderConfigured($provider);
        $latestLog = AisSyncLog::latest('synced_at')->first();

        $status = 'unconfigured';
        $message = "Live AIS feed ({$provider}) is not configured yet. Add your API key in .env and run php artisan ais:sync to stream real cargo vessels.";

        if ($configured) {
            if ($latestLog && $latestLog->status === 'success') {
                $status = 'connected';
                $message = "Connected to {$latestLog->provider} · Last sync {$latestLog->synced_at?->diffForHumans()} ({$latestLog->vessels_upserted} vessels updated).";
            } elseif ($latestLog && $latestLog->status === 'failed') {
                $status = 'unavailable';
                $message = "AIS data is temporarily unavailable: {$latestLog->message}";
            } else {
                $status = 'ready';
                $message = "API key configured for {$provider}. Click Sync AIS Feed or run php artisan ais:sync to pull live vessels.";
            }
        } elseif ($latestLog && $latestLog->status === 'failed') {
            $status = 'unavailable';
            $message = $latestLog->message;
        }

        return [
            'provider' => $provider,
            'configured' => $configured,
            'status' => $status,
            'message' => $message,
            'last_sync_at' => $latestLog?->synced_at?->toIso8601String(),
            'last_sync_human' => $latestLog?->synced_at?->diffForHumans(),
        ];
    }

    public function serializeVessel(Vessel $vessel, ?int $staleMinutes = null, ?User $viewer = null): array
    {
        $freshness = $vessel->freshnessStatus($staleMinutes);
        $movementState = $vessel->effectiveMovementState($staleMinutes);
        $visibleShipments = $vessel->shipments;
        if ($viewer && $viewer->isCustomer()) {
            $visibleShipments = $visibleShipments->where('customer_id', $viewer->id)->values();
        }

        return [
            'id' => $vessel->id,
            'mmsi' => $vessel->mmsi,
            'imo' => $vessel->imo,
            'name' => $vessel->name,
            'callsign' => $vessel->callsign,
            'vessel_type' => $vessel->vessel_type,
            'ais_type_code' => $vessel->ais_type_code,
            'flag_country' => $vessel->flag_country,
            'flag_code' => $vessel->flag_code,
            'latitude' => $vessel->latitude,
            'longitude' => $vessel->longitude,
            'speed_knots' => $vessel->speed_knots,
            'course' => $vessel->course,
            'heading' => $vessel->heading,
            'nav_status' => $vessel->nav_status,
            'origin_port' => $vessel->origin_port,
            'destination_port' => $vessel->destination_port,
            'destination_locode' => $vessel->destination_locode,
            'eta' => $vessel->eta?->format('M d, Y H:i'),
            'eta_iso' => $vessel->eta?->toIso8601String(),
            'draught' => $vessel->draught,
            'length' => $vessel->length,
            'width' => $vessel->width,
            'region' => $vessel->region,
            'data_source' => $vessel->data_source,
            'freshness' => $freshness,
            'movement_state' => $movementState,
            'is_live' => $freshness === 'live',
            'is_stale' => $freshness === 'stale',
            'ais_provider' => $vessel->ais_provider,
            'last_ais_at' => $vessel->last_ais_at?->format('M d, Y H:i:s'),
            'last_ais_iso' => $vessel->last_ais_at?->toIso8601String(),
            'last_ais_human' => $vessel->last_ais_at?->diffForHumans() ?? 'No timestamp',
            'detail_url' => route('map.vessels.show', $vessel),
            'track' => $vessel->positions->map(fn (VesselPosition $p) => [
                'lat' => $p->latitude,
                'lng' => $p->longitude,
                'speed' => $p->speed_knots,
                'course' => $p->course,
                'time' => $p->recorded_at?->format('M d, H:i'),
            ])->values(),
            'linked_shipments_count' => $visibleShipments->count(),
            'linked_shipments' => $visibleShipments->map(fn ($s) => [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'status' => $s->current_status,
                'origin' => $s->origin?->city,
                'destination' => $s->destination?->city,
                'eta' => $s->estimated_arrival?->format('M d, Y H:i'),
                'url' => route('shipments.show', $s),
            ])->values(),
        ];
    }
}
