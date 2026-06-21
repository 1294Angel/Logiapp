<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\RunShowSortJob;
use App\Models\BlockedPassenger;
use App\Models\CarAssignment;
use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Notifications\CarAssignmentNotification;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class LogisticsController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view logistics'), 403);

        $query = Show::where('is_active', true)
            ->where('start_date', '>=', today())
            ->with(['showGroups.group', 'signups', 'carAssignments']);

        if (auth()->user()->hasRole('group-admin')) {
            $query->whereHas('showGroups', fn ($q) =>
                $q->where('group_id', auth()->user()->group_id)->whereNotNull('enrolled_at')
            );
        }

        $shows = $query->orderBy('start_date')->get();

        $showStats = $shows->map(function (Show $show) {
            $assignedCount   = $show->carAssignments->count();
            $passengerCount  = $show->signups->where('role', 'passenger')->where('status', 'confirmed')->count();
            $unassignedCount = max(0, $passengerCount - $assignedCount);
            $sortRan         = $show->carAssignments->isNotEmpty();

            return [
                'show'           => $show,
                'assigned'       => $assignedCount,
                'unassigned'     => $unassignedCount,
                'sort_ran'       => $sortRan,
                'has_issues'     => $unassignedCount > 0,
            ];
        });

        return view('admin.logistics.index', compact('showStats'));
    }

    public function show(Show $show)
    {
        abort_unless(auth()->user()->can('view logistics'), 403);

        $show->load(['showGroups.group', 'signups.user', 'carAssignments']);

        $enrolledGroupIds = $show->showGroups()->whereNotNull('enrolled_at')->pluck('group_id');

        if (auth()->user()->hasRole('group-admin')) {
            abort_unless($enrolledGroupIds->contains(auth()->user()->group_id), 403);
            $enrolledGroupIds = collect([auth()->user()->group_id]);
        }

        $groups = Group::whereIn('id', $enrolledGroupIds)->get();

        $groupStats = $groups->map(function (Group $group) use ($show) {
            $driverSignupIds = $show->signups
                ->where('role', 'driver')
                ->where('status', 'confirmed')
                ->filter(fn ($s) => $s->user?->group_id === $group->id)
                ->pluck('id');

            $assignedCount = CarAssignment::whereIn('driver_signup_id', $driverSignupIds)->count();

            $passengerSignups = $show->signups
                ->where('role', 'passenger')
                ->where('status', 'confirmed')
                ->filter(fn ($s) => $s->user?->group_id === $group->id);

            $assignedPassengerIds = CarAssignment::whereIn('driver_signup_id', $driverSignupIds)
                ->pluck('passenger_signup_id');

            $unassigned = $passengerSignups->whereNotIn('id', $assignedPassengerIds);

            $latestAssignment = CarAssignment::whereIn('driver_signup_id', $driverSignupIds)
                ->orderByDesc('sort_run_at')
                ->first();

            return [
                'group'            => $group,
                'driver_count'     => $driverSignupIds->count(),
                'passenger_count'  => $passengerSignups->count(),
                'assigned'         => $assignedCount,
                'unassigned'       => $unassigned->values(),
                'sort_ran_at'      => $latestAssignment?->sort_run_at,
                'has_issues'       => $unassigned->isNotEmpty(),
            ];
        });

        return view('admin.logistics.show', compact('show', 'groupStats'));
    }

    public function groupDetail(Show $show, Group $group)
    {
        abort_unless(auth()->user()->can('view logistics'), 403);

        $enrolledGroupIds = $show->showGroups()->whereNotNull('enrolled_at')->pluck('group_id');
        abort_unless($enrolledGroupIds->contains($group->id), 404);

        if (auth()->user()->hasRole('group-admin')) {
            abort_unless(auth()->user()->group_id === $group->id, 403);
        }

        // Eager-load all assignment data
        $driverSignups = $show->signups()
            ->where('role', 'driver')
            ->where('status', 'confirmed')
            ->whereHas('user', fn ($q) => $q->where('group_id', $group->id))
            ->with([
                'user',
                'passengerAssignments.passengerSignup.user',
                'passengerAssignments.passengerSignup.pickupLocation',
                'fuelCalculation',
            ])
            ->get();

        $allPassengerSignups = $show->signups()
            ->where('role', 'passenger')
            ->where('status', 'confirmed')
            ->whereHas('user', fn ($q) => $q->where('group_id', $group->id))
            ->with(['user', 'pickupLocation', 'carAssignment'])
            ->get();

        $assignedPassengerIds = $driverSignups
            ->flatMap(fn ($d) => $d->passengerAssignments->pluck('passenger_signup_id'))
            ->unique();

        $unassignedPassengers = $allPassengerSignups->whereNotIn('id', $assignedPassengerIds)->values();

        $totalSeats   = $driverSignups->sum(fn ($d) => $d->user->car_seats ?? 4);
        $totalAssigned = $assignedPassengerIds->count();

        $latestSortAt = $driverSignups
            ->flatMap(fn ($d) => $d->passengerAssignments)
            ->max('sort_run_at');

        // Build blocked passenger map for use in the modal
        $driverUserIds = $driverSignups->pluck('user_id');
        $blockedMap = BlockedPassenger::whereIn('driver_id', $driverUserIds)
            ->get()
            ->groupBy('driver_id')
            ->map(fn ($rows) => $rows->pluck('passenger_id')->all())
            ->toArray();

        return view('admin.logistics.group-detail', compact(
            'show', 'group', 'driverSignups', 'allPassengerSignups',
            'unassignedPassengers', 'totalSeats', 'totalAssigned',
            'latestSortAt', 'blockedMap'
        ));
    }

    public function assign(Request $request, Show $show, Group $group)
    {
        abort_unless(auth()->user()->can('override assignments') || auth()->user()->can('run sort'), 403);
        $this->enforceGroupScope($show, $group);

        $request->validate([
            'passenger_signup_id' => ['required', 'exists:show_signups,id'],
            'driver_signup_id'    => ['required', 'exists:show_signups,id'],
        ]);

        $passengerSignup = ShowSignup::findOrFail($request->passenger_signup_id);
        $driverSignup    = ShowSignup::with('user')->findOrFail($request->driver_signup_id);

        // Ensure both belong to this show and group
        abort_unless($passengerSignup->show_id === $show->id && $driverSignup->show_id === $show->id, 403);
        abort_unless($passengerSignup->user?->group_id === $group->id && $driverSignup->user?->group_id === $group->id, 403);

        // Check capacity
        $usedSeats = $driverSignup->passengerAssignments()->where('passenger_signup_id', '!=', $passengerSignup->id)->count();
        $capacity = ($driverSignup->user->car_seats ?? 4) - $usedSeats;
        abort_unless($capacity > 0, 422);

        // Check blocked passengers
        $isBlocked = BlockedPassenger::where('driver_id', $driverSignup->user_id)
            ->where('passenger_id', $passengerSignup->user_id)
            ->exists();
        abort_if($isBlocked, 422);

        // Get old driver for audit
        $oldAssignment = CarAssignment::where('show_id', $show->id)
            ->where('passenger_signup_id', $passengerSignup->id)
            ->first();

        CarAssignment::updateOrCreate(
            ['show_id' => $show->id, 'passenger_signup_id' => $passengerSignup->id],
            [
                'driver_signup_id'   => $driverSignup->id,
                'pickup_location_id' => $passengerSignup->pickup_location_id,
                'pickup_status'      => 'pending',
                'sort_run_at'        => now(),
            ]
        );

        $passengerSignup->update(['needs_re_sort' => false]);

        // Notify passenger
        $passengerSignup->load('user', 'show');
        if ($passengerSignup->user) {
            Notification::send(collect([$passengerSignup->user]), new CarAssignmentNotification($show, $passengerSignup));
        }

        AuditService::log('assignment.manual_override', $show, [
            'passenger_signup_id' => $passengerSignup->id,
            'old_driver_signup_id' => $oldAssignment?->driver_signup_id,
        ], [
            'passenger_signup_id' => $passengerSignup->id,
            'new_driver_signup_id' => $driverSignup->id,
        ]);

        return back()->with('success', 'Passenger assigned successfully.');
    }

    public function unassign(Request $request, Show $show, Group $group)
    {
        abort_unless(auth()->user()->can('override assignments') || auth()->user()->can('run sort'), 403);
        $this->enforceGroupScope($show, $group);

        $request->validate([
            'passenger_signup_id' => ['required', 'exists:show_signups,id'],
        ]);

        $passengerSignup = ShowSignup::findOrFail($request->passenger_signup_id);

        CarAssignment::where('show_id', $show->id)
            ->where('passenger_signup_id', $passengerSignup->id)
            ->delete();

        $passengerSignup->update(['needs_re_sort' => true]);

        AuditService::log('assignment.manual_unassign', $show, [
            'passenger_signup_id' => $passengerSignup->id,
        ], []);

        return back()->with('success', 'Passenger unassigned.');
    }

    public function runSort(Request $request, Show $show, Group $group)
    {
        abort_unless(auth()->user()->can('run sort'), 403);
        $this->enforceGroupScope($show, $group);

        RunShowSortJob::dispatch($show);

        AuditService::log('sort.manual_trigger', $show, [], [
            'dispatched_by' => auth()->id(),
            'group_id'      => $group->id,
        ]);

        return back()->with('success', 'Sort job dispatched — refresh in a moment to see results.');
    }

    private function enforceGroupScope(Show $show, Group $group): void
    {
        $enrolledGroupIds = $show->showGroups()->whereNotNull('enrolled_at')->pluck('group_id');
        abort_unless($enrolledGroupIds->contains($group->id), 404);

        if (auth()->user()->hasRole('group-admin')) {
            abort_unless(auth()->user()->group_id === $group->id, 403);
        }
    }
}
