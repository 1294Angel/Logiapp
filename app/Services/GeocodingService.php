<?php

namespace App\Services;

use App\Models\PickupLocation;
use App\Models\Show;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodingService
{
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.google_maps.key', '');
    }

    public function geocodeAddress(string $address): ?array
    {
        if (empty($this->apiKey)) {
            Log::warning('GeocodingService: no API key configured');
            return null;
        }

        $cacheKey = 'geocode:' . md5($address);

        return Cache::remember($cacheKey, now()->addHours(24), function () use ($address) {
            try {
                $response = Http::get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $address,
                    'key'     => $this->apiKey,
                ]);

                $data = $response->json();

                if (($data['status'] ?? '') !== 'OK' || empty($data['results'])) {
                    Log::warning('GeocodingService: bad response', ['status' => $data['status'] ?? 'unknown', 'address' => $address]);
                    return null;
                }

                $location = $data['results'][0]['geometry']['location'];

                return ['lat' => (float) $location['lat'], 'lng' => (float) $location['lng']];
            } catch (\Throwable $e) {
                Log::error('GeocodingService: exception', ['message' => $e->getMessage(), 'address' => $address]);
                return null;
            }
        });
    }

    public function geocodeShow(Show $show): bool
    {
        $coords = $this->geocodeAddress($show->location_address);

        if (! $coords) {
            return false;
        }

        $show->updateQuietly(['lat' => $coords['lat'], 'lng' => $coords['lng']]);

        return true;
    }

    public function geocodePickupLocation(PickupLocation $location): bool
    {
        $coords = $this->geocodeAddress($location->address);

        if (! $coords) {
            return false;
        }

        $location->updateQuietly(['lat' => $coords['lat'], 'lng' => $coords['lng']]);

        return true;
    }
}
