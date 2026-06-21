<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Jobs\PickupDeclinedJob;
use App\Models\CarAssignment;
use App\Models\Show;
use App\Services\AuditService;
use App\Services\FuelCostService;

class DriverPickupController extends Controller
{
    public function index(Show $show)
    {
        $user = auth()->user();

        $driverSignup = $show->signups()
            ->where('user_id', $user->id)
            ->where('role', 'driver')
            ->where('status', '!=', 'cancelled')
            ->first();

        abort_unless($driverSignup, 403);

        $assignments = $driverSignup->passengerAssignments()
            ->with(['passengerSignup.user', 'passengerSignup.pickupLocation'])
            ->get();

        $hasAssignments = $assignments->isNotEmpty();
        $confirmedCount = $assignments->where('pickup_status', 'confirmed')->count();
        $fuelCalculation = $driverSignup->fuelCalculation()->with('passengerShares.passengerSignup.user')->first();

        return view('member.shows.pickups', compact('show', 'driverSignup', 'assignments', 'hasAssignments', 'confirmedCount', 'fuelCalculation'));
    }

    public function confirm(Show $show, CarAssignment $assignment)
    {
        $this->authoriseAssignment($show, $assignment);

        $assignment->update([
            'pickup_status'      => 'confirmed',
            'pickup_location_id' => $assignment->passengerSignup->pickup_location_id,
        ]);

        AuditService::log('assignment.pickup_confirmed', $assignment, [], [
            'passenger_signup_id' => $assignment->passenger_signup_id,
        ]);

        $this->recalculateFuelIfAllResolved($show);

        return back()->with('success', 'Pickup confirmed.');
    }

    public function decline(Show $show, CarAssignment $assignment)
    {
        $this->authoriseAssignment($show, $assignment);

        $assignment->update(['pickup_status' => 'declined']);

        AuditService::log('assignment.pickup_declined', $assignment, [], [
            'passenger_signup_id' => $assignment->passenger_signup_id,
        ]);

        // Reset passenger signup for re-sort
        $assignment->passengerSignup->update(['status' => 'pending']);

        PickupDeclinedJob::dispatch($assignment);

        return back()->with('success', 'Pickup declined. The Reeve has been notified.');
    }

    private function recalculateFuelIfAllResolved(Show $show): void
    {
        $driverSignup = $show->signups()
            ->where('user_id', auth()->id())
            ->where('role', 'driver')
            ->first();

        if (! $driverSignup) {
            return;
        }

        $allResolved = $driverSignup->passengerAssignments()
            ->where('pickup_status', 'pending')
            ->doesntExist();

        if ($allResolved) {
            $confirmedSignups = $driverSignup->passengerAssignments()
                ->where('pickup_status', 'confirmed')
                ->with('passengerSignup')
                ->get()
                ->pluck('passengerSignup')
                ->all();

            app(FuelCostService::class)->calculate($driverSignup, $confirmedSignups);
        }
    }

    private function authoriseAssignment(Show $show, CarAssignment $assignment): void
    {
        abort_unless($assignment->show_id === $show->id, 404);

        $driverSignup = $show->signups()
            ->where('user_id', auth()->id())
            ->where('role', 'driver')
            ->first();

        abort_unless($driverSignup && $assignment->driver_signup_id === $driverSignup->id, 403);
    }
}
