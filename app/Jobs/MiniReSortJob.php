<?php

namespace App\Jobs;

use App\Jobs\Notifications\AssignmentUpdatedJob;
use App\Jobs\Notifications\ManualInterventionRequiredJob;
use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Services\AuditService;
use App\Services\SortEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MiniReSortJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly Show $show,
        public readonly Group $group,
        public readonly ShowSignup $affectedPassengerSignup,
    ) {}

    public function handle(SortEngine $sortEngine): void
    {
        $success = $sortEngine->miniReSort($this->show, $this->group, $this->affectedPassengerSignup);

        AuditService::log('sort.re_run', $this->show, [], [
            'group_id'            => $this->group->id,
            'passenger_signup_id' => $this->affectedPassengerSignup->id,
            'success'             => $success,
        ]);

        if ($success) {
            AssignmentUpdatedJob::dispatch($this->affectedPassengerSignup);
        } else {
            ManualInterventionRequiredJob::dispatch(
                $this->show,
                $this->group,
                $this->affectedPassengerSignup,
                'driver_dropout',
            );
        }
    }
}
