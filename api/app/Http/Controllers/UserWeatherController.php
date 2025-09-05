<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Weather\WeatherService;
use Illuminate\Http\JsonResponse;

class UserWeatherController extends Controller
{
    public function show(int $id, WeatherService $weatherService): JsonResponse
    {
        $user = User::findOrFail($id);
        // dd($weatherService->getCurrentForUser($user->id, $user->latitude, $user->longitude));
        try {
            return response()->json(
                $weatherService->getCurrentForUser($user->id, $user->latitude, $user->longitude)
            );
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Weather unavailable, Try again Later'], 503);
        }
    }
}
