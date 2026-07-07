<?php

namespace App\Actions;

use App\Models\BlockedPassenger;
use App\Models\Show;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EraseUserData
{
    public function __invoke(User $user): void
    {
        $emailHash = $user->email_hash;

        DB::transaction(function () use ($user, $emailHash) {
            $upcomingShowIds = Show::where('start_date', '>=', now())->pluck('id');

            $user->showSignups()
                ->whereIn('show_id', $upcomingShowIds)
                ->where('status', '!=', 'cancelled')
                ->update(['status' => 'cancelled', 'needs_re_sort' => true]);

            $user->pickupLocations()->delete();

            BlockedPassenger::where(fn ($q) => $q
                ->where('driver_id', $user->id)
                ->orWhere('passenger_id', $user->id)
            )->delete();

            if ($emailHash) {
                DB::table('password_reset_tokens')->where('email', $emailHash)->delete();
            }

            DB::table('sessions')->where('user_id', $user->id)->delete();

            $user->name             = 'Deleted User';
            $user->email            = null;
            $user->username         = null;
            $user->car_seats        = null;
            $user->mpg              = null;
            $user->willing_to_drive = false;
            $user->erased_at        = now();
            $user->save();
        });
    }
}
