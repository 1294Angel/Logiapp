<?php

namespace App\Jobs;

use App\Models\PickupLocation;
use App\Services\GeocodingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GeocodePickupLocationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly PickupLocation $location) {}

    public function handle(GeocodingService $geocoding): void
    {
        $result = $geocoding->geocodePickupLocation($this->location);

        if (! $result) {
            Log::warning('GeocodePickupLocationJob: geocoding failed', ['location_id' => $this->location->id, 'address' => $this->location->address]);
        }
    }
}
