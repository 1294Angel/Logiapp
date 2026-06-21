<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\PickupLocation;
use App\Models\Show;
use Illuminate\Http\Request;

class PickupLocationController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'label'   => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
        ]);

        auth()->user()->pickupLocations()->create([
            'label'      => $request->label,
            'address'    => $request->address,
            'is_default' => auth()->user()->pickupLocations()->count() === 0,
        ]);

        return back()->with('success', 'Pickup location added.');
    }

    public function setDefault(PickupLocation $location)
    {
        abort_unless(auth()->id() === $location->user_id, 403);

        $location->update(['is_default' => true]);

        return back()->with('success', 'Default pickup location updated.');
    }

    public function destroy(PickupLocation $location)
    {
        abort_unless(auth()->id() === $location->user_id, 403);

        // Warn if attached to an upcoming show signup
        $upcomingSignup = auth()->user()->showSignups()
            ->where('pickup_location_id', $location->id)
            ->whereHas('show', fn ($q) => $q->where('start_date', '>=', today()))
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($upcomingSignup) {
            return back()->with('error',
                'This location is used for an upcoming show (' . $upcomingSignup->show->name . '). Remove it from that signup first.'
            );
        }

        $location->delete();

        return back()->with('success', 'Pickup location deleted.');
    }
}
