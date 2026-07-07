<?php

namespace App\Observers;

use App\Jobs\GeocodePickupLocationJob;
use App\Models\PickupLocation;

class PickupLocationObserver
{
    public function saved(PickupLocation $location): void
    {
        $addressChanged = $location->getOriginal('address') !== $location->address;

        if ($addressChanged || (! $location->lat && ! $location->lng)) {
            GeocodePickupLocationJob::dispatch($location);
        }
    }
}
