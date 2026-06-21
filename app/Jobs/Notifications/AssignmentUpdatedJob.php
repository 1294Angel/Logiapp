<?php

namespace App\Jobs\Notifications;

use App\Models\ShowSignup;
use App\Notifications\CarAssignmentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class AssignmentUpdatedJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ShowSignup $passengerSignup) {}

    public function handle(): void
    {
        $user = $this->passengerSignup->user;
        $show = $this->passengerSignup->show;

        if ($user && $show) {
            Notification::send(collect([$user]), new CarAssignmentNotification($show, $this->passengerSignup));
        }
    }
}
