<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WeatherService
{
    /**
     * Fetch live weather telemetry for coordinates with graceful error & fallback handling.
     */
    public function getWeather(float $latitude, float $longitude, bool $useCache = true): array
    {
        $cacheKey = sprintf('saskeh_weather_%.2f_%.2f', $latitude, $longitude);

        if (!$useCache) {
            return $this->fetchLiveWeather($latitude, $longitude);
        }

        return Cache::remember($cacheKey, 600, function () use ($latitude, $longitude) {
            return $this->fetchLiveWeather($latitude, $longitude);
        });
    }

    protected function fetchLiveWeather(float $latitude, float $longitude): array
    {
        $timeout = (int) config('services.openweather.timeout', 5);
        $apiKey = config('services.openweather.key');

        try {
            if (!empty($apiKey)) {
                $owBase = rtrim((string) config('services.openweather.base_url', 'https://api.openweathermap.org/data/2.5'), '/');
                $response = Http::timeout($timeout)->get("{$owBase}/weather", [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'units' => 'metric',
                    'appid' => $apiKey,
                ]);

                if ($response->successful() && is_array($response->json()) && isset($response->json()['main'])) {
                    $data = $response->json();
                    return [
                        'source' => 'OpenWeatherMap',
                        'temperature' => round((float) ($data['main']['temp'] ?? 24.0), 1),
                        'condition' => ucfirst($data['weather'][0]['description'] ?? 'Fair'),
                        'icon' => $this->mapWeatherIcon($data['weather'][0]['main'] ?? 'Clear'),
                        'wind_speed' => round(((float) ($data['wind']['speed'] ?? 3.5)) * 3.6, 1),
                        'humidity' => (int) ($data['main']['humidity'] ?? 65),
                        'is_live' => true,
                        'status' => 'ok',
                        'error' => null,
                    ];
                }

                Log::warning('OpenWeatherMap failed or returned empty data', ['status' => $response->status()]);
            }

            $omBase = rtrim((string) config('services.openmeteo.base_url', 'https://api.open-meteo.com/v1'), '/');
            $response = Http::timeout($timeout)->get("{$omBase}/forecast", [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                'timezone' => 'auto',
            ]);

            if ($response->successful() && is_array($response->json()) && !empty($response->json()['current'])) {
                $current = $response->json()['current'];
                $wCode = (int) ($current['weather_code'] ?? 0);

                return [
                    'source' => 'Open-Meteo',
                    'temperature' => round((float) ($current['temperature_2m'] ?? 24.5), 1),
                    'condition' => $this->interpretWmoCode($wCode),
                    'icon' => $this->wmoIcon($wCode),
                    'wind_speed' => round((float) ($current['wind_speed_10m'] ?? 14.0), 1),
                    'humidity' => (int) ($current['relative_humidity_2m'] ?? 65),
                    'is_live' => true,
                    'status' => 'ok',
                    'error' => null,
                ];
            }

            $errorMessage = $response->successful()
                ? 'Weather API returned empty telemetry data.'
                : "Weather API returned HTTP {$response->status()}.";
        } catch (ConnectionException $e) {
            Log::warning("WeatherService timeout/connection error: {$e->getMessage()}");
            $errorMessage = 'Weather API timed out or is unreachable.';
        } catch (Throwable $e) {
            Log::warning("WeatherService error: {$e->getMessage()}");
            $errorMessage = 'Weather API unavailable.';
        }

        return $this->unavailableResponse($errorMessage);
    }

    protected function unavailableResponse(string $errorMessage): array
    {
        return [
            'source' => 'Unavailable',
            'temperature' => null,
            'condition' => 'Weather telemetry unavailable',
            'icon' => 'cloud-off',
            'wind_speed' => null,
            'humidity' => null,
            'is_live' => false,
            'status' => 'unavailable',
            'error' => $errorMessage,
        ];
    }

    protected function interpretWmoCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2], true) => 'Partly Cloudy',
            $code === 3 => 'Overcast',
            in_array($code, [45, 48], true) => 'Foggy / Low Visibility',
            in_array($code, [51, 53, 55], true) => 'Light Drizzle',
            in_array($code, [61, 63, 65], true) => 'Rain Showers',
            in_array($code, [71, 73, 75], true) => 'Snow Flurries',
            in_array($code, [80, 81, 82], true) => 'Heavy Showers',
            in_array($code, [95, 96, 99], true) => 'Thunderstorm',
            default => 'Fair Corridor Conditions',
        };
    }

    protected function wmoIcon(int $code): string
    {
        return match (true) {
            $code === 0 => 'sun',
            in_array($code, [1, 2], true) => 'cloud-sun',
            $code === 3 => 'cloud',
            in_array($code, [45, 48], true) => 'cloud-fog',
            in_array($code, [51, 53, 55, 61, 63, 65, 80, 81, 82], true) => 'cloud-rain',
            in_array($code, [71, 73, 75], true) => 'snowflake',
            in_array($code, [95, 96, 99], true) => 'cloud-lightning',
            default => 'wind',
        };
    }

    protected function mapWeatherIcon(string $main): string
    {
        return match (strtolower($main)) {
            'clear' => 'sun',
            'clouds' => 'cloud-sun',
            'rain', 'drizzle' => 'cloud-rain',
            'thunderstorm' => 'cloud-lightning',
            'snow' => 'snowflake',
            'fog', 'mist' => 'cloud-fog',
            default => 'wind',
        };
    }
}
