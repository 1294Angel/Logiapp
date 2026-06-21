<?php

namespace App\Jobs;

use App\Models\Show;
use App\Services\GeocodingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GeocodeShowJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly Show $show) {}

    public function handle(GeocodingService $geocoding): void
    {
        $result = $geocoding->geocodeShow($this->show);

        if (! $result) {
            Log::warning('GeocodeShowJob: geocoding failed', ['show_id' => $this->show->id, 'address' => $this->show->location_address]);
        }
    }
}
