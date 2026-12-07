<?php

namespace App\Services\Ais;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MarineTrafficClient
{
    public function isConfigured(): bool
    {
        return !empty(config('services.ais.marinetraffic.api_key'));
    }

    /**
     * Fetch live vessel positions via MarineTraffic REST API (prepaid credit model, max 100 req/min).
     */
    public function fetchVessels(array $mmsiFilter = []): array
    {
        $apiKey = (string) config('services.ais.marinetraffic.api_key');
        if ($apiKey === '') {
            return [
                'success' => false,
                'status' => 'unconfigured',
                'provider' => 'marinetraffic',
                'error' => 'MARINETRAFFIC_API_KEY is not configured in .env.',
                'vessels' => [],
            ];
        }

        $baseUrl = rtrim((string) config('services.ais.marinetraffic.base_url', 'https://services.marinetraffic.com/api'), '/');
        $timeout = (int) config('services.ais.marinetraffic.timeout', 8);

        $url = !empty($mmsiFilter)
            ? "{$baseUrl}/exportvessel/v:5/{$apiKey}/mmsi:" . urlencode((string) $mmsiFilter[0]) . '/protocol:jsono/msgtype:extended'
            : "{$baseUrl}/exportvessels/v:8/{$apiKey}/protocol:jsono/msgtype:extended/shiptype:7,8";

        try {
            $response = Http::timeout($timeout)->acceptJson()->get($url);

            if ($response->status() === 429) {
                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'marinetraffic',
                    'error' => 'MarineTraffic API rate limit exceeded (HTTP 429).',
                    'vessels' => [],
                ];
            }

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'marinetraffic',
                    'error' => "MarineTraffic API returned HTTP {$response->status()}.",
                    'vessels' => [],
                ];
            }

            $payload = $response->json();
            if (isset($payload['errors']) || isset($payload['error'])) {
                $err = $payload['error'] ?? json_encode($payload['errors']);
                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'marinetraffic',
                    'error' => "MarineTraffic error: {$err}",
                    'vessels' => [],
                ];
            }

            if (!is_array($payload)) {
                return [
                    'success' => false,
                    'status' => 'unavailable',
                    'provider' => 'marinetraffic',
                    'error' => 'MarineTraffic API returned an invalid response format.',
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
                'provider' => 'marinetraffic',
                'error' => null,
                'vessels' => $vessels,
            ];
        } catch (ConnectionException $e) {
            Log::warning("MarineTraffic connection error: {$e->getMessage()}");
            return [
                'success' => false,
                'status' => 'unavailable',
                'provider' => 'marinetraffic',
                'error' => 'MarineTraffic API timed out or is unreachable.',
                'vessels' => [],
            ];
        } catch (Throwable $e) {
            Log::error("MarineTraffic unexpected error: {$e->getMessage()}");
            return [
                'success' => false,
                'status' => 'unavailable',
                'provider' => 'marinetraffic',
                'error' => 'Unable to process MarineTraffic API response.',
                'vessels' => [],
            ];
        }
    }

    public function normalizeRecord(array $row): ?array
    {
        $mmsi = trim((string) ($row['MMSI'] ?? ''));
        $lat = isset($row['LAT']) ? (float) $row['LAT'] : (isset($row['LATITUDE']) ? (float) $row['LATITUDE'] : null);
        $lng = isset($row['LON']) ? (float) $row['LON'] : (isset($row['LONGITUDE']) ? (float) $row['LONGITUDE'] : null);

        if ($mmsi === '' || $lat === null || $lng === null) {
            return null;
        }

        // MarineTraffic SPEED is reported in knots x10 (e.g., 145 => 14.5 knots)
        $rawSpeed = $row['SPEED'] ?? null;
        $speedKnots = is_numeric($rawSpeed) ? round(((float) $rawSpeed) / 10, 2) : null;
        $aisTypeCode = isset($row['SHIPTYPE']) && is_numeric($row['SHIPTYPE']) ? (int) $row['SHIPTYPE'] : null;
        $name = trim((string) ($row['SHIPNAME'] ?? '')) ?: "VESSEL {$mmsi}";
        $flagMid = MaritimeHelper::flagFromMmsi($mmsi);
        $navCode = isset($row['STATUS']) && is_numeric($row['STATUS']) ? (int) $row['STATUS'] : null;

        $lastAisAt = null;
        if (!empty($row['TIMESTAMP'])) {
            try {
                $lastAisAt = Carbon::parse($row['TIMESTAMP'])->setTimezone(config('app.timezone', 'UTC'));
            } catch (Throwable) {
                $lastAisAt = Carbon::now();
            }
        }

        return [
            'mmsi' => $mmsi,
            'imo' => !empty($row['IMO']) ? (string) $row['IMO'] : null,
            'name' => $name,
            'callsign' => !empty($row['CALLSIGN']) ? trim((string) $row['CALLSIGN']) : null,
            'vessel_type' => MaritimeHelper::classifyVesselType($aisTypeCode, $row['TYPE_NAME'] ?? null, $name),
            'ais_type_code' => $aisTypeCode,
            'flag_country' => $row['FLAG'] ?? $flagMid['country'],
            'flag_code' => $row['FLAG'] ?? $flagMid['code'],
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_knots' => $speedKnots,
            'course' => isset($row['COURSE']) ? round((float) $row['COURSE'], 2) : null,
            'heading' => isset($row['HEADING']) && (int) $row['HEADING'] < 360 ? (int) $row['HEADING'] : null,
            'nav_status' => MaritimeHelper::navStatusLabel($navCode),
            'ais_nav_status_code' => $navCode,
            'origin_port' => !empty($row['LAST_PORT']) ? trim((string) $row['LAST_PORT']) : null,
            'destination_port' => !empty($row['DESTINATION']) ? trim((string) $row['DESTINATION']) : null,
            'destination_locode' => !empty($row['NEXT_PORT_LOCODE']) ? trim((string) $row['NEXT_PORT_LOCODE']) : null,
            'eta' => MaritimeHelper::parseAisEta($row['ETA'] ?? null),
            'draught' => isset($row['DRAUGHT']) ? round(((float) $row['DRAUGHT']) / 10, 2) : null,
            'length' => isset($row['LENGTH']) ? (int) $row['LENGTH'] : null,
            'width' => isset($row['WIDTH']) ? (int) $row['WIDTH'] : null,
            'region' => MaritimeHelper::regionFromCoordinates($lat, $lng),
            'last_ais_at' => $lastAisAt ?? Carbon::now(),
            'ais_provider' => 'marinetraffic',
            'raw_payload' => $row,
        ];
    }
}
