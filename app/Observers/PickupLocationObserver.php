<?php

namespace App\Observers;

use App\Jobs\GeocodePickupLocationJob;
use App\Models\PickupLocation;

class PickupLocationObserver
{
    public function saved(PickupLocation $location): void
    {
        if ($location->wasChanged('address') || (! $location->lat && ! $location->lng)) {
            GeocodePickupLocationJob::dispatch($location);
        }
    }
}
