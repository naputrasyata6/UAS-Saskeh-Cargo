<?php

namespace App\Services\Ais;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class VesselFinderClient
{
    public function isConfigured(): bool
    {
        return !empty(config('services.ais.vesselfinder.api_key'));
    }

    /**
     * Fetch live AIS vessel records using VesselFinder REST API (/vessels or /livedata).
     * Requires commercial/trial credit-based API userkey in VESSELFINDER_API_KEY.
     */
    public function fetchVessels(array $mmsiFilter = [], array $imoFilter = []): array
    {
        $apiKey = (string) config('services.ais.vesselfinder.api_key');
        if ($apiKey === '') {
            return [
                'success' => false,
                'status' => 'unconfigured',
                'provider' => 'vesselfinder',
                'error' => 'VESSELFINDER_API_KEY is not configured in .env.',
                'vessels' => [],
            ];
        }

        $baseUrl = rtrim((string) config('services.ais.vesselfinder.base_url', 'https://api.vesselfinder.com'), '/');
        $timeout = (int) config('services.ais.vesselfinder.timeout', 8);

        $endpoint = (!empty($mmsiFilter) || !empty($imoFilter)) ? '/vessels' : '/livedata';
        $params = [
            'userkey' => $apiKey,
            'format' => 'json',
            'extradata' => 'voyage,master',
        ];

        if (!empty($mmsiFilter)) {
            $params['mmsi'] = implode(',', array_slice($mmsiFilter, 0, 50));
        }
        if (!empty($imoFilter)) {
            $params['imo'] = implode(',', array_slice($imoFilter, 0, 50));
        }

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get("{$baseUrl}{$endpoint}", $params);

            $headerError = $response->header('X-API-ERROR');
            if (!$response->successful() || !empty($headerError)) {
                $err = $headerError ?: "VesselFinder API returned HTTP {$response->status()}.";
                Log::warning('VesselFinder API error', ['status' => $response->status(), 'error' => $err]);

                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'vesselfinder',
                    'error' => $err,
                    'vessels' => [],
                ];
            }

            $payload = $response->json();
            if (is_array($payload) && isset($payload['error'])) {
                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'vesselfinder',
                    'error' => (string) $payload['error'],
                    'vessels' => [],
                ];
            }

            if (!is_array($payload)) {
                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'vesselfinder',
                    'error' => 'VesselFinder API returned an unexpected payload.',
                    'vessels' => [],
                ];
            }

            $vessels = [];
            foreach ($payload as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $normalized = $this->normalizeRecord($row);
                if ($normalized !== null) {
                    $vessels[] = $normalized;
                }
            }

            return [
                'success' => true,
                'status' => 'ok',
                'provider' => 'vesselfinder',
                'error' => null,
                'vessels' => $vessels,
                'credits' => [
                    'cost' => $response->header('X-API-CREDIT-COST'),
                    'balance' => $response->header('X-API-BALANCE-NEW'),
                ],
            ];
        } catch (ConnectionException $e) {
            Log::warning("VesselFinder connection timeout: {$e->getMessage()}");
            return [
                'success' => false,
                'status' => 'unavailable',
                'provider' => 'vesselfinder',
                'error' => 'VesselFinder API request timed out or is unreachable.',
                'vessels' => [],
            ];
        } catch (Throwable $e) {
            Log::error("VesselFinder unexpected failure: {$e->getMessage()}");
            return [
                'success' => false,
                'status' => 'unavailable',
                'provider' => 'vesselfinder',
                'error' => 'Unable to retrieve data from VesselFinder API.',
                'vessels' => [],
            ];
        }
    }

    public function normalizeRecord(array $row): ?array
    {
        $ais = $row['AIS'] ?? $row;
        $master = $row['MASTERDATA'] ?? [];
        $voyage = $row['VOYAGE'] ?? [];

        $mmsi = trim((string) ($ais['MMSI'] ?? ''));
        $lat = isset($ais['LATITUDE']) ? (float) $ais['LATITUDE'] : null;
        $lng = isset($ais['LONGITUDE']) ? (float) $ais['LONGITUDE'] : null;

        if ($mmsi === '' || $lat === null || $lng === null) {
            return null;
        }

        $aisTypeCode = isset($ais['TYPE']) && is_numeric($ais['TYPE']) ? (int) $ais['TYPE'] : null;
        $rawType = $master['TYPE'] ?? (is_string($ais['TYPE'] ?? null) ? $ais['TYPE'] : null);
        $name = trim((string) ($master['NAME'] ?? $ais['NAME'] ?? '')) ?: "VESSEL {$mmsi}";

        $flagFromMid = MaritimeHelper::flagFromMmsi($mmsi);
        $flagCountry = $master['FLAG'] ?? $flagFromMid['country'];
        $navCode = isset($ais['NAVSTAT']) && is_numeric($ais['NAVSTAT']) ? (int) $ais['NAVSTAT'] : null;

        $lastAisAt = null;
        if (!empty($ais['TSTAMP'])) {
            try {
                $lastAisAt = Carbon::parse($ais['TSTAMP'])->setTimezone(config('app.timezone', 'UTC'));
            } catch (Throwable) {
                $lastAisAt = Carbon::now();
            }
        }

        return [
            'mmsi' => $mmsi,
            'imo' => !empty($master['IMO'] ?? $ais['IMO'] ?? null) ? (string) ($master['IMO'] ?? $ais['IMO']) : null,
            'name' => $name,
            'callsign' => !empty($ais['CALLSIGN']) ? trim((string) $ais['CALLSIGN']) : null,
            'vessel_type' => MaritimeHelper::classifyVesselType($aisTypeCode, $rawType, $name),
            'ais_type_code' => $aisTypeCode,
            'flag_country' => $flagCountry,
            'flag_code' => $flagFromMid['code'],
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_knots' => isset($ais['SPEED']) ? round((float) $ais['SPEED'], 2) : null,
            'course' => isset($ais['COURSE']) ? round((float) $ais['COURSE'], 2) : null,
            'heading' => isset($ais['HEADING']) && (int) $ais['HEADING'] < 360 ? (int) $ais['HEADING'] : null,
            'nav_status' => MaritimeHelper::navStatusLabel($navCode),
            'ais_nav_status_code' => $navCode,
            'origin_port' => !empty($voyage['LAST_PORT']) ? trim((string) $voyage['LAST_PORT']) : null,
            'destination_port' => !empty($ais['DESTINATION']) ? trim((string) $ais['DESTINATION']) : null,
            'destination_locode' => !empty($voyage['LOCODE']) ? trim((string) $voyage['LOCODE']) : null,
            'eta' => MaritimeHelper::parseAisEta($ais['ETA'] ?? null),
            'draught' => isset($ais['DRAUGHT']) ? round((float) $ais['DRAUGHT'], 2) : null,
            'length' => isset($ais['A'], $ais['B']) ? ((int) $ais['A'] + (int) $ais['B']) : null,
            'width' => isset($ais['C'], $ais['D']) ? ((int) $ais['C'] + (int) $ais['D']) : null,
            'region' => MaritimeHelper::regionFromCoordinates($lat, $lng),
            'last_ais_at' => $lastAisAt ?? Carbon::now(),
            'ais_provider' => 'vesselfinder',
            'raw_payload' => $row,
        ];
    }
}
