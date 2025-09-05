<?php

namespace App\Services\Weather;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class WeatherService
{

    private const CACHE_TTL_SECONDS = 3600; //1hours

    public function __construct(private WeatherClient $client) {}

    //Try to pull from cache
    //TODO: maybe wrap below in a try catch? so i can fall back to stale cache cleanly:

    public function getCurrentForUser(int $userId, float $lat, float $long): array
    {
        $key = "user:{$userId}:weather:v1";
        $cached = Cache::get($key);

        // Fresh cache fast-path
        if ($cached && $this->isDataWithinCacheLimit(Arr::get($cached, 'updated_at'))) {
            return $cached;
        }

        // Try live fetch
        try {
            $data = $this->fetchAndMap($lat, $long);
            Cache::put($key, $data, self::CACHE_TTL_SECONDS);
            return $data;
        } catch (\Throwable $e) {
            //  TODO:: Maybe add some stale fallback?? but let caller decide what to do now
            // if ($allowStale && $cached) {
            //     return $cached + ['_stale' => true];
            // }
            throw $e;
        }

        // return Cache::remember($key, now()->addHour(), fn () => $this->fetchAndMap($lat, $long));
    }

    //Api call to get the lastest data
    public function refreshForUser(int $userId, float $lat, float $long): array
    {
        $data = $this->fetchAndMap($lat, $long);
        Cache::put("user:{$userId}:weather:v1", $data, self::CACHE_TTL_SECONDS);
        return $data;
    }

    private function fetchAndMap(float $lat, float $long): array
    {
      $raw = $this->client->currentWeather($lat, $long);
      return $this->customWeatherArrayMap($raw);
    }

    //change this below if weather API provider changes
    private function customWeatherArrayMap(array $raw): array
    {
        return [
            'updated_at'   => now()->toIso8601String(),
            'temp'        => Arr::get($raw, 'main.temp'),
            'feels_like'  => Arr::get($raw, 'main.feels_like'),
            'humidity'    => Arr::get($raw, 'main.humidity'),
            'wind_speed'  => Arr::get($raw, 'wind.speed'),
            'condition'   => Arr::get($raw, 'weather.0.main'),
            'description' => Arr::get($raw, 'weather.0.description'),
            'icon'        => Arr::get($raw, 'weather.0.icon'),
        ];
    }

    private function isDataWithinCacheLimit(?string $iso): bool
    {
        // If there's no timestamp, we can’t trust the cache.
        if (!$iso) return false;
        $convertedDateTime = Carbon::make($iso);
        if (!$convertedDateTime) return false;
        //return if datetime is valid and within 1 hour window.
        return $convertedDateTime->greaterThanOrEqualTo(now()->subSeconds(self::CACHE_TTL_SECONDS));
    }
}
