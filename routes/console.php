<?php

use App\Actions\EraseUserData;
use App\Jobs\RunShowSortJob;
use App\Models\Group;
use App\Models\Show;
use App\Models\User;
use App\Notifications\ShowNowPublicNotification;
use App\Notifications\ShowReminderNotification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-sort: run daily at 08:00 for unsorted shows within their sort window
Schedule::call(function () {
    Show::where('is_active', true)
        ->whereDoesntHave('carAssignments')
        ->where('start_date', '>', now()->toDateString())
        ->whereRaw('start_date <= DATE_ADD(CURDATE(), INTERVAL sort_days_before DAY)')
        ->each(fn (Show $show) => RunShowSortJob::dispatch($show));
})->dailyAt('08:00')->name('auto-sort-shows')->withoutOverlapping();

// Reminder notifications: run daily at 07:00 for shows whose reminder window is today
Schedule::call(function () {
    Show::where('is_active', true)
        ->whereNotNull('reminder_days_before')
        ->whereRaw('start_date = DATE_ADD(CURDATE(), INTERVAL reminder_days_before DAY)')
        ->each(function (Show $show) {
            $show->signups()
                ->where('status', '!=', 'cancelled')
                ->with(['user', 'pickupLocation'])
                ->each(fn ($signup) => $signup->user?->notify(new ShowReminderNotification($show, $signup)));
        });
})->dailyAt('07:00')->name('show-reminders')->withoutOverlapping();

// Show-public notifications: run daily at 09:00 for shows that just became public
Schedule::call(function () {
    $shows = Show::where('public_from', '<=', now())
        ->where('public_from', '>=', now()->subDay())
        ->where('is_active', true)
        ->get();

    foreach ($shows as $show) {
        $enrolledGroupIds = $show->showGroups()->whereNotNull('enrolled_at')->pluck('group_id');

        User::whereIn('group_id', $enrolledGroupIds)
            ->where('is_active', true)
            ->each(fn (User $member) => $member->notify(new ShowNowPublicNotification($show)));
    }
})->dailyAt('09:00')->name('show-public-notifications')->withoutOverlapping();

// GDPR retention: run nightly to purge data beyond its retention period
Schedule::call(function () {
    $cutoff = now()->subYears((int) setting('data_retention_years', 1));

    User::onlyTrashed()->where('deleted_at', '<', $cutoff)->each(function (User $user) {
        (new EraseUserData)($user);
        $user->forceDelete();
    });

    Show::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();
    Group::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();

    $tokenExpiry = config('auth.passwords.users.expire', 60) + 60;
    DB::table('password_reset_tokens')->where('created_at', '<', now()->subMinutes($tokenExpiry))->delete();

    $sessionExpiry = now()->subMinutes(config('session.lifetime', 120))->timestamp;
    DB::table('sessions')->where('last_activity', '<', $sessionExpiry)->delete();

    DB::table('audit_logs')->where('created_at', '<', now()->subYears((int) setting('audit_log_retention_years', 2)))->delete();
})->daily()->name('gdpr-retention')->withoutOverlapping();
