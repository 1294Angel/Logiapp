<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Show;
use App\Models\TentSpaceOffer;

class ShowListingController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $shows = Show::visibleToMember($user)
            ->orderBy('start_date')
            ->get()
            ->map(function (Show $show) use ($user) {
                $show->userSignup = $show->signups()->where('user_id', $user->id)->first();

                return $show;
            });

        return view('member.shows.index', compact('shows'));
    }

    public function show(Show $show)
    {
        $user = auth()->user();

        // Enforce member visibility
        abort_unless(
            $show->public_from <= now() && $show->is_active &&
            $show->showGroups()->where('group_id', $user->group_id)->whereNotNull('enrolled_at')->exists(),
            404
        );

        $userSignup = $show->signups()->where('user_id', $user->id)->first();

        // Accommodation: group members offering tent spaces for this show (scoped to user's group)
        $tentOffers = $show->signups()
            ->where('tent_spaces_available', '>', 0)
            ->whereHas('user', fn ($q) => $q->where('group_id', $user->group_id))
            ->with('user')
            ->get();

        $canSignUp = ! $userSignup && $show->public_from <= now() && $show->is_active;
        $canCancel = $userSignup && $show->start_date->isAfter(now()->addWeek());

        // Fuel cost data
        $fuelCalculation = null;
        $myFuelShare = null;

        if ($userSignup && $userSignup->status !== 'cancelled') {
            if ($userSignup->role === 'driver') {
                $fuelCalculation = $userSignup->fuelCalculation()->with('passengerShares')->first();
            } elseif ($userSignup->role === 'passenger') {
                $assignment = $userSignup->carAssignment()->with('driverSignup.fuelCalculation')->first();
                if ($assignment?->driverSignup?->fuelCalculation) {
                    $fuelCalculation = $assignment->driverSignup->fuelCalculation;
                    $myFuelShare = $fuelCalculation->passengerShares()
                        ->where('passenger_signup_id', $userSignup->id)
                        ->first();
                }
            }
        }

        // Tent space offers — scoped to user's group only (privacy)
        $tentSpaceOffers = TentSpaceOffer::whereHas('offeringSignup', function ($q) use ($show, $user) {
            $q->where('show_id', $show->id)
              ->whereHas('user', fn ($u) => $u->where('group_id', $user->group_id));
        })->where('status', '!=', 'full')
          ->with(['offeringSignup.user'])
          ->get();

        return view('member.shows.show', compact(
            'show', 'userSignup', 'tentOffers', 'canSignUp', 'canCancel',
            'fuelCalculation', 'myFuelShare', 'tentSpaceOffers'
        ));
    }
}
