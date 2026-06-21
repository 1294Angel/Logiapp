<?php

use App\Actions\EraseUserData;
use App\Jobs\RunShowSortJob;
use App\Models\Group;
use App\Models\Show;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;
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

// GDPR retention: run nightly to purge data beyond its retention period
Schedule::call(function () {
    $cutoff = now()->subYear();

    // Anonymise then hard-delete users soft-deleted more than 12 months ago
    User::onlyTrashed()->where('deleted_at', '<', $cutoff)->each(function (User $user) {
        (new EraseUserData)($user, softDelete: false);
        $user->forceDelete();
    });

    // Hard-delete shows and groups soft-deleted more than 12 months ago
    Show::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();
    Group::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();

    // Prune expired password reset tokens (expire in 60 min; keep 2 h buffer)
    $tokenExpiry = config('auth.passwords.users.expire', 60) + 60;
    DB::table('password_reset_tokens')->where('created_at', '<', now()->subMinutes($tokenExpiry))->delete();

    // Prune sessions idle beyond the configured session lifetime
    $sessionExpiry = now()->subMinutes(config('session.lifetime', 120))->timestamp;
    DB::table('sessions')->where('last_activity', '<', $sessionExpiry)->delete();
})->daily()->name('gdpr-retention')->withoutOverlapping();
