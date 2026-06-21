<?php

namespace App\Observers;

use App\Jobs\GeocodeShowJob;
use App\Models\Show;

class ShowObserver
{
    public function saved(Show $show): void
    {
        if ($show->wasChanged('location_address') || (! $show->lat && ! $show->lng)) {
            GeocodeShowJob::dispatch($show);
        }
    }
}
