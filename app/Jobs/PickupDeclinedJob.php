<?php

namespace App\Jobs;

use App\Models\CarAssignment;
use App\Models\Group;
use App\Models\User;
use App\Notifications\PickupDeclinedNotification;
use App\Notifications\ReevePickupDeclinedNotification;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

// Stage 8: notifies passenger and Reeve that a pickup was declined
class PickupDeclinedJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly CarAssignment $assignment) {}

    public function handle(): void
    {
        $show = $this->assignment->show;
        $passengerSignup = $this->assignment->passengerSignup;
        $driverSignup = $this->assignment->driverSignup;

        if (! $show || ! $passengerSignup || ! $driverSignup) {
            return;
        }

        $passenger = $passengerSignup->user;
        $driver = $driverSignup->user;

        // Notify the passenger
        if ($passenger) {
            Notification::send(collect([$passenger]), new PickupDeclinedNotification($show));
        }

        // Notify the Reeve
        $group = $passenger?->group;
        if ($group) {
            $reeves = $this->reevesForGroup($group);
            if ($reeves->isNotEmpty() && $passenger && $driver) {
                Notification::send($reeves, new ReevePickupDeclinedNotification($show, $passenger, $driver));
            }
        }

        AuditService::log('notification.pickup_declined', null, [
            'assignment_id'       => $this->assignment->id,
            'driver_signup_id'    => $this->assignment->driver_signup_id,
            'passenger_signup_id' => $this->assignment->passenger_signup_id,
        ]);
    }

    private function reevesForGroup(Group $group)
    {
        $reeves = User::role('group-admin')->where('group_id', $group->id)->get();

        if ($reeves->isEmpty()) {
            $reeves = User::role(['super-admin', 'admin'])->get();
        }

        return $reeves;
    }
}
