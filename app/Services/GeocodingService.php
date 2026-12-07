<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeocodingService
{
    /**
     * Geocode a city/address/country query using OpenStreetMap Nominatim API.
     * Handles timeouts, HTTP errors, empty payloads, and unreachable services gracefully.
     */
    public function search(string $query, int $limit = 5): array
    {
        $query = trim($query);
        if ($query === '') {
            return [
                'success' => false,
                'source' => 'OpenStreetMap Nominatim',
                'results' => [],
                'error' => 'Search query cannot be empty.',
            ];
        }

        $baseUrl = rtrim((string) config('services.nominatim.base_url', 'https://nominatim.openstreetmap.org'), '/');
        $userAgent = (string) config('services.nominatim.user_agent', 'SaskehCargoPlatform/1.0');
        $timeout = (int) config('services.nominatim.timeout', 5);

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/search", [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => max(1, min(10, $limit)),
                    'addressdetails' => 1,
                ]);

            if (!$response->successful()) {
                Log::warning('GeocodingService HTTP error', [
                    'status' => $response->status(),
                    'query' => $query,
                ]);

                return [
                    'success' => false,
                    'source' => 'OpenStreetMap Nominatim',
                    'results' => [],
                    'error' => "Geocoding service returned HTTP {$response->status()}.",
                ];
            }

            $payload = $response->json();
            if (!is_array($payload) || empty($payload)) {
                return [
                    'success' => true,
                    'source' => 'OpenStreetMap Nominatim',
                    'results' => [],
                    'error' => 'No matching coordinates found for the specified location.',
                ];
            }

            $results = collect($payload)->map(function (array $item) {
                $address = $item['address'] ?? [];
                return [
                    'display_name' => $item['display_name'] ?? 'Unknown Location',
                    'city' => $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['state'] ?? '',
                    'country' => $address['country'] ?? '',
                    'latitude' => isset($item['lat']) ? round((float) $item['lat'], 7) : null,
                    'longitude' => isset($item['lon']) ? round((float) $item['lon'], 7) : null,
                ];
            })->filter(fn ($r) => $r['latitude'] !== null && $r['longitude'] !== null)->values()->all();

            return [
                'success' => true,
                'source' => 'OpenStreetMap Nominatim',
                'results' => $results,
                'error' => empty($results) ? 'Geocoding response contained no valid coordinates.' : null,
            ];
        } catch (ConnectionException $e) {
            Log::warning("GeocodingService timeout/connection error: {$e->getMessage()}");

            return [
                'success' => false,
                'source' => 'OpenStreetMap Nominatim',
                'results' => [],
                'error' => 'Geocoding API request timed out or is currently unreachable.',
            ];
        } catch (Throwable $e) {
            Log::error("GeocodingService unexpected failure: {$e->getMessage()}");

            return [
                'success' => false,
                'source' => 'OpenStreetMap Nominatim',
                'results' => [],
                'error' => 'Unable to process geocoding response at this time.',
            ];
        }
    }
}
