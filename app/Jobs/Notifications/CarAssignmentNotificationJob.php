<?php

namespace App\Jobs\Notifications;

use App\Models\Group;
use App\Models\Show;
use App\Notifications\CarAssignmentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class CarAssignmentNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly Group $group,
    ) {}

    public function handle(): void
    {
        // Notify drivers
        $driverSignups = $this->show->signups()
            ->where('status', 'confirmed')
            ->where('role', 'driver')
            ->whereHas('user', fn ($q) => $q->where('group_id', $this->group->id))
            ->with(['user', 'passengerAssignments'])
            ->get()
            ->filter(fn ($s) => $s->passengerAssignments->isNotEmpty());

        foreach ($driverSignups as $signup) {
            Notification::send(collect([$signup->user]), new CarAssignmentNotification($this->show, $signup));
        }

        // Notify passengers
        $passengerSignups = $this->show->signups()
            ->where('status', 'confirmed')
            ->where('role', 'passenger')
            ->whereHas('user', fn ($q) => $q->where('group_id', $this->group->id))
            ->whereHas('carAssignment')
            ->with(['user', 'carAssignment.driverSignup.user'])
            ->get();

        foreach ($passengerSignups as $signup) {
            Notification::send(collect([$signup->user]), new CarAssignmentNotification($this->show, $signup));
        }
    }
}
