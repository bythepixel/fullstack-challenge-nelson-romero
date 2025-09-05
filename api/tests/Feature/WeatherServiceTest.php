<?php

namespace Tests\Feature;

use App\Services\Weather\WeatherService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    // TODO: Add a test where API fails after first call,return cache
    // TODO: Add TTL expiry test by simulating time advancement ?

    public function test_maps_and_caches_weather_data()
    {
        Http::fake([
            '*' => Http::response([
                'main' => ['temp' => 72, 'feels_like' => 71, 'humidity' => 55],
                'wind' => ['speed' => 5.5],
                'weather' => [['main' => 'Clouds', 'description' => 'few clouds', 'icon' => '02d']],
            ], 200),
        ]);

        Cache::flush();
        $weatherService = app(WeatherService::class);

        //First call should hit the weather API and cache the result
        $resultNew = $weatherService->getCurrentForUser(1, 61.2, -149.9);
        $this->assertEquals(72, $resultNew['temp']);
        $this->assertArrayHasKey('updated_at', $resultNew);

        // 2This call should come from cache (no new HTTP request)
        $resultCached = $weatherService->getCurrentForUser(1, 61.2, -149.9);
        $this->assertEquals(72, $resultCached['temp']);

        // make sure we only made ONE HTTP call (cache used on 2nd call)
        Http::assertSentCount(1);
    }
}
