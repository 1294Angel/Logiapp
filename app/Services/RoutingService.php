<?php

namespace App\Services;

use App\Models\ShowSignup;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RoutingService
{
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.google_maps.key', '');
    }

    /**
     * @param  array<int, array{lat: float, lng: float}|string>  $waypoints
     * @return array{total_distance_miles: float, total_duration_minutes: float}|null
     */
    public function calculateRoute(array $waypoints): ?array
    {
        if (count($waypoints) < 2) {
            return null;
        }

        if (empty($this->apiKey)) {
            Log::warning('RoutingService: no API key configured');
            return null;
        }

        $cacheKey = 'route:' . md5(serialize($waypoints));

        return Cache::remember($cacheKey, now()->addHour(), function () use ($waypoints) {
            try {
                $origins      = implode('|', array_map(fn ($w) => $this->formatWaypoint($w), array_slice($waypoints, 0, -1)));
                $destinations = implode('|', array_map(fn ($w) => $this->formatWaypoint($w), array_slice($waypoints, 1)));

                $response = Http::get('https://maps.googleapis.com/maps/api/distancematrix/json', [
                    'origins'      => $origins,
                    'destinations' => $destinations,
                    'units'        => 'imperial',
                    'key'          => $this->apiKey,
                ]);

                $data = $response->json();

                if (($data['status'] ?? '') !== 'OK') {
                    Log::warning('RoutingService: bad response', ['status' => $data['status'] ?? 'unknown']);
                    return null;
                }

                $totalMetres  = 0;
                $totalSeconds = 0;

                foreach ($data['rows'] as $row) {
                    $element = $row['elements'][0] ?? null;
                    if (! $element || ($element['status'] ?? '') !== 'OK') {
                        Log::warning('RoutingService: element not OK', ['element' => $element]);
                        return null;
                    }
                    $totalMetres  += $element['distance']['value'];
                    $totalSeconds += $element['duration']['value'];
                }

                return [
                    'total_distance_miles'   => round($totalMetres / 1609.344, 2),
                    'total_duration_minutes' => round($totalSeconds / 60, 1),
                ];
            } catch (\Throwable $e) {
                Log::error('RoutingService: exception', ['message' => $e->getMessage()]);
                return null;
            }
        });
    }

    /**
     * Route: driver home → each confirmed pickup → show venue → return to driver home
     *
     * @param  ShowSignup[]  $confirmedPassengerSignups
     */
    public function buildDriverRoute(ShowSignup $driverSignup, array $confirmedPassengerSignups): ?array
    {
        $driverStart = $this->driverStartPoint($driverSignup);
        $showVenue   = $this->showVenuePoint($driverSignup);

        if (! $driverStart || ! $showVenue) {
            Log::warning('RoutingService: missing driver start or show venue', ['signup_id' => $driverSignup->id]);
            return null;
        }

        $waypoints = [$driverStart];

        foreach ($confirmedPassengerSignups as $passengerSignup) {
            $point = $this->passengerPickupPoint($passengerSignup);
            if ($point) {
                $waypoints[] = $point;
            }
        }

        $waypoints[] = $showVenue;
        $waypoints[] = $driverStart; // return trip

        return $this->calculateRoute($waypoints);
    }

    private function driverStartPoint(ShowSignup $driverSignup): string|array|null
    {
        $user            = $driverSignup->user;
        $defaultLocation = $user->pickupLocations()->where('is_default', true)->first()
            ?? $user->pickupLocations()->first();

        if (! $defaultLocation) {
            return null;
        }

        if ($defaultLocation->lat && $defaultLocation->lng) {
            return ['lat' => (float) $defaultLocation->lat, 'lng' => (float) $defaultLocation->lng];
        }

        return $defaultLocation->address;
    }

    private function showVenuePoint(ShowSignup $driverSignup): string|array|null
    {
        $show = $driverSignup->show;

        if ($show->lat && $show->lng) {
            return ['lat' => (float) $show->lat, 'lng' => (float) $show->lng];
        }

        return $show->location_address ?: null;
    }

    private function passengerPickupPoint(ShowSignup $passengerSignup): string|array|null
    {
        $location = $passengerSignup->pickupLocation;

        if (! $location) {
            return null;
        }

        if ($location->lat && $location->lng) {
            return ['lat' => (float) $location->lat, 'lng' => (float) $location->lng];
        }

        return $location->address;
    }

    private function formatWaypoint(string|array $waypoint): string
    {
        if (is_array($waypoint)) {
            return $waypoint['lat'] . ',' . $waypoint['lng'];
        }

        return $waypoint;
    }
}
