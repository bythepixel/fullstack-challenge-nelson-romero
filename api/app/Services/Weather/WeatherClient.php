<?php

namespace App\Services\Weather;

use Illuminate\Support\Facades\Http;

class WeatherClient
{
  // TODO: In future, wrap this in a rate limiter to avoid hitting API too often
  // TODO: Consider adding WeatherClientInterface for multiple provider support
  // TODO: continued thought maybe a WeatherProviderInterface to support failover provider (e.g., weather.gov) if OpenWeather fails.
  // TODO: consider a fall back call IF API cancels -> CHECK DB -> IF DB EMPTY show last data -> if none then 'Try again Later'

    public function currentWeather(float $lat, float $lon): array
    {
        $resp = Http::baseUrl(config('services.weather.base_url'))
            ->timeout(2) //this is to try and ensure the app donest 'hang' and waiting - go to cache fallback
            ->retry(2, 500) // only retry twice at a max 500ms
            ->get('/weather', [
                'lat'   => $lat,
                'lon'   => $lon,
                'appid' => config('services.weather.key'),
                'units' => 'imperial', // imperial -> Fahrenheit; metric would be Celsius.
            ]);

        $resp->throw(); // if 400 or 500 throw error
        return $resp->json();
    }
}
