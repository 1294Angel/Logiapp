<?php

use App\Jobs\RunShowSortJob;
use App\Models\Show;
use App\Models\ShowGroup;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Inspiring;
use App\Notifications\ShowNowPublicNotification;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-sort: run daily at 08:00 for any show starting in exactly 7 days that hasn't been sorted yet
Schedule::call(function () {
    $targetDate = now()->addDays(7)->toDateString();

    $shows = Show::where('start_date', $targetDate)
        ->where('is_active', true)
        ->whereDoesntHave('carAssignments')
        ->get();

    foreach ($shows as $show) {
        RunShowSortJob::dispatch($show);
    }
})->dailyAt('08:00')->name('auto-sort-shows')->withoutOverlapping();

// Show-public notifications: run daily at 09:00 for shows that just became public
Schedule::call(function () {
    $shows = Show::where('public_from', '<=', now())
        ->where('public_from', '>=', now()->subDay())
        ->where('is_active', true)
        ->get();

    foreach ($shows as $show) {
        $enrolledGroups = $show->showGroups()->whereNotNull('enrolled_at')->with('group.members')->get();
        foreach ($enrolledGroups as $showGroup) {
            if ($showGroup->group && $showGroup->group->members->isNotEmpty()) {
                Notification::send($showGroup->group->members, new ShowNowPublicNotification($show));
            }
        }
    }
})->dailyAt('09:00')->name('show-public-notifications')->withoutOverlapping();
