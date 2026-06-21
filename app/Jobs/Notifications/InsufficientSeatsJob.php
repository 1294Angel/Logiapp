<?php

namespace App\Jobs\Notifications;

use App\Models\Group;
use App\Models\Show;
use App\Models\User;
use App\Notifications\InsufficientSeatsNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class InsufficientSeatsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly Group $group,
        public readonly int $driverSeats,
        public readonly int $passengerCount,
    ) {}

    public function handle(): void
    {
        $reeves = $this->reevesForGroup($this->group);

        if ($reeves->isNotEmpty()) {
            Notification::send($reeves, new InsufficientSeatsNotification(
                $this->show,
                $this->group,
                $this->driverSeats,
                $this->passengerCount,
            ));
        }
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
