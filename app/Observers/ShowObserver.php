<?php

namespace App\Observers;

use App\Jobs\GeocodeShowJob;
use App\Models\Show;

class ShowObserver
{
    public function saved(Show $show): void
    {
        $addressChanged = $show->getOriginal('location_address') !== $show->location_address;

        if ($addressChanged || (! $show->lat && ! $show->lng)) {
            GeocodeShowJob::dispatch($show);
        }
    }
}
