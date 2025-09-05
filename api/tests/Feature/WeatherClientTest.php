<?php

namespace Tests\Feature;

use App\Services\Weather\WeatherClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherClientTest extends TestCase
{

    // NOTE: This test makes a real API call. In CI or production we would mock it with Http::fake().

    public function test_fetches_weather_data_with_http_fake()
    {
        Http::fake([
            '*' => Http::response([
                'main' => ['temp' => 65],
                'weather' => [['main' => 'Clear', 'description' => 'clear sky']],
                'wind' => ['speed' => 3.4],
            ], 200),
        ]);

        $client = app(WeatherClient::class);
        $data = $client->currentWeather(61.2176, -149.8997); // Anchorage, AK

        //confirm key
        $this->assertArrayHasKey('main', $data);
        //confirm data
        $this->assertEquals(65, $data['main']['temp']);
    }

    // TODO: Add negative test case (simulate API 500 or timeout) to confirm WeatherClient fails gracefully.
    public function test_can_fetch_live_weather_with_real_api_key()
    {
        if (! env('WEATHER_API_KEY')) {
            $this->markTestSkipped('No WEATHER_API_KEY set in .env');
        }

        $client = app(WeatherClient::class);
        $data = $client->currentWeather(61.2176, -149.8997);

        $this->assertArrayHasKey('main', $data);
        $this->assertArrayHasKey('temp', $data['main']);
        $this->assertArrayHasKey('weather', $data);
    }
}
