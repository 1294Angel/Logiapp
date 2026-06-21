<?php

namespace App\Jobs\Notifications;

use App\Models\Group;
use App\Models\Show;
use App\Models\User;
use App\Notifications\NoDriversNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class NoDriversJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Show $show,
        public readonly Group $group,
    ) {}

    public function handle(): void
    {
        $reeves = $this->reevesForGroup($this->group);

        if ($reeves->isNotEmpty()) {
            Notification::send($reeves, new NoDriversNotification($this->show, $this->group));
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
