<?php

namespace App\Services\Common;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Ambil data cuaca & suhu terkini secara server-side (API key aman di .env)
     * dengan cache 20 menit dan fallback aman jika offline/timeout.
     *
     * @return array{temp: int, condition: string, label: string, location: string, is_live: bool}
     */
    public function getCurrentWeather(): array
    {
        $lat = (float) config('services.weather.lat', -7.4706);
        $lon = (float) config('services.weather.lon', 110.2178);
        $label = (string) config('services.weather.label', 'Pabrik Mirasa');
        $apiKey = trim((string) config('services.weather.api_key', ''));
        $provider = $apiKey !== '' ? (string) config('services.weather.provider', 'openweathermap') : 'open_meteo';

        $cacheKey = sprintf('erp_weather_%s_%.4f_%.4f', $provider, $lat, $lon);

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $weather = $apiKey !== '' && $provider === 'openweathermap'
            ? $this->fetchOpenWeatherMap($lat, $lon, $apiKey, $label)
            : $this->fetchOpenMeteo($lat, $lon, $label);

        if ($weather !== null) {
            Cache::put($cacheKey, $weather, now()->addMinutes(20));
            return $weather;
        }

        $fallback = [
            'temp'      => 28,
            'condition' => 'clear',
            'label'     => 'Cerah (Default)',
            'location'  => $label,
            'is_live'   => false,
        ];

        // Cache fallback singkat (3 menit) agar tidak memperlambat setiap request saat offline.
        Cache::put($cacheKey, $fallback, now()->addMinutes(3));

        return $fallback;
    }

    private function fetchOpenWeatherMap(float $lat, float $lon, string $apiKey, string $location): ?array
    {
        try {
            $res = Http::timeout(4)
                ->acceptJson()
                ->get('https://api.openweathermap.org/data/2.5/weather', [
                    'lat'   => $lat,
                    'lon'   => $lon,
                    'appid' => $apiKey,
                    'units' => 'metric',
                    'lang'  => 'id',
                ]);

            if (!$res->successful()) {
                return null;
            }

            $data = $res->json();
            if (!isset($data['main']['temp'])) {
                return null;
            }

            $owmId = (int) ($data['weather'][0]['id'] ?? 800);
            $desc = (string) ($data['weather'][0]['description'] ?? 'Cerah');

            return [
                'temp'      => (int) round((float) $data['main']['temp']),
                'condition' => $this->mapOwmCondition($owmId),
                'label'     => ucfirst($desc),
                'location'  => $location,
                'is_live'   => true,
            ];
        } catch (\Throwable $e) {
            Log::warning('OpenWeatherMap fetch failed: ' . $e->getMessage());
            return null;
        }
    }

    private function fetchOpenMeteo(float $lat, float $lon, string $location): ?array
    {
        try {
            $res = Http::timeout(4)
                ->acceptJson()
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude'  => $lat,
                    'longitude' => $lon,
                    'current'   => 'temperature_2m,weather_code',
                    'timezone'  => 'Asia/Jakarta',
                ]);

            if (!$res->successful()) {
                return null;
            }

            $current = $res->json('current');
            if (!is_array($current) || !isset($current['temperature_2m'])) {
                return null;
            }

            $wmoCode = (int) ($current['weather_code'] ?? 0);
            [$condition, $label] = $this->mapWmoCode($wmoCode);

            return [
                'temp'      => (int) round((float) $current['temperature_2m']),
                'condition' => $condition,
                'label'     => $label,
                'location'  => $location,
                'is_live'   => true,
            ];
        } catch (\Throwable $e) {
            Log::warning('Open-Meteo fetch failed: ' . $e->getMessage());
            return null;
        }
    }

    private function mapOwmCondition(int $id): string
    {
        if ($id >= 200 && $id < 300) {
            return 'storm';
        }
        if ($id >= 300 && $id < 600) {
            return 'rain';
        }
        if ($id === 800) {
            return 'clear';
        }
        if ($id === 801 || $id === 802) {
            return 'partly_cloudy';
        }
        return 'cloudy';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function mapWmoCode(int $code): array
    {
        return match (true) {
            $code === 0                  => ['clear', 'Cerah'],
            in_array($code, [1, 2], true) => ['partly_cloudy', 'Cerah Berawan'],
            in_array($code, [3, 45, 48], true) => ['cloudy', 'Berawan'],
            $code >= 51 && $code <= 67   => ['rain', 'Hujan Ringan'],
            $code >= 80 && $code <= 82   => ['rain', 'Hujan'],
            $code >= 95                  => ['storm', 'Hujan Petir'],
            default                      => ['partly_cloudy', 'Berawan'],
        };
    }
}
