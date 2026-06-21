<?php

namespace App\Jobs;

use App\Jobs\Notifications\InsufficientSeatsJob;
use App\Jobs\Notifications\NoDriversJob;
use App\Jobs\Notifications\PassengersUnassignedJob;
use App\Models\Show;
use App\Services\AuditService;
use App\Services\SortEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunShowSortJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly Show $show) {}

    public function handle(SortEngine $sortEngine): void
    {
        $result = $sortEngine->runForShow($this->show);

        $totalAssigned = 0;
        $totalUnassigned = 0;

        foreach ($result->groupResults as $groupId => $groupResult) {
            $totalAssigned += $groupResult->assignedCount;
            $totalUnassigned += $groupResult->unassignedCount;

            if (! $groupResult->success && $groupResult->errorMessage === 'No confirmed drivers for this group.') {
                NoDriversJob::dispatch($this->show, $groupResult->group);
                continue;
            }

            if ($groupResult->unassignedCount > 0) {
                PassengersUnassignedJob::dispatch(
                    $this->show,
                    $groupResult->group,
                    $groupResult->unassignedCount,
                    $groupResult->unassignedSignups,
                );
            }

            // Notify assigned members of their car assignments
            if ($groupResult->assignedCount > 0) {
                \App\Jobs\Notifications\CarAssignmentNotificationJob::dispatch($this->show, $groupResult->group);
            }

            // Check if total driver seats < total passengers
            $drivers = $this->show->signups()
                ->where('status', 'confirmed')
                ->where('role', 'driver')
                ->whereHas('user', fn ($q) => $q->where('group_id', $groupResult->group->id))
                ->with('user')
                ->get();

            $totalSeats = $drivers->sum(fn ($d) => $d->user->car_seats ?? 4);
            $passengerCount = $this->show->signups()
                ->where('status', 'confirmed')
                ->where('role', 'passenger')
                ->whereHas('user', fn ($q) => $q->where('group_id', $groupResult->group->id))
                ->count();

            if ($totalSeats < $passengerCount) {
                InsufficientSeatsJob::dispatch($this->show, $groupResult->group, $totalSeats, $passengerCount);
            }
        }

        AuditService::log('sort.run', null, [
            'show_id'          => $this->show->id,
            'show_name'        => $this->show->name,
            'total_assigned'   => $totalAssigned,
            'total_unassigned' => $totalUnassigned,
            'has_errors'       => $result->hasErrors,
            'errors'           => $result->errors,
        ]);
    }
}
