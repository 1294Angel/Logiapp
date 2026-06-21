<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\BlockedPassenger;
use App\Models\User;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show()
    {
        $user = auth()->user()->load('pickupLocations', 'showSignups.show', 'blockedPassengers.passenger');

        $pastSignups = $user->showSignups
            ->filter(fn ($s) => $s->show && $s->show->end_date->isPast() && $s->status !== 'cancelled')
            ->sortByDesc(fn ($s) => $s->show->start_date);

        $blockedIds = $user->blockedPassengers->pluck('passenger_id');

        $groupMembers = $user->group_id
            ? User::where('group_id', $user->group_id)
                ->where('id', '!=', $user->id)
                ->whereNotIn('id', $blockedIds)
                ->where('is_active', true)
                ->whereDoesntHave('roles', fn ($q) => $q->where('exclude_from_sort', true))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        return view('member.account.show', compact('user', 'pastSignups', 'groupMembers'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'willing_to_drive' => ['boolean'],
            'car_seats'        => ['nullable', 'integer', 'min:1', 'max:20'],
            'mpg'              => ['nullable', 'numeric', 'min:1', 'max:200'],
        ]);

        $data['willing_to_drive'] = $request->boolean('willing_to_drive');

        // Clear driving details if no longer willing to drive
        if (! $data['willing_to_drive']) {
            $data['car_seats'] = null;
            $data['mpg'] = null;
        }

        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function blockPassenger(User $user)
    {
        $driver = auth()->user();

        abort_unless($driver->willing_to_drive, 403);
        abort_if($user->id === $driver->id, 422);

        BlockedPassenger::firstOrCreate([
            'driver_id'    => $driver->id,
            'passenger_id' => $user->id,
        ]);

        return back()->with('success', "{$user->name} added to your avoid list.");
    }

    public function unblockPassenger(User $user)
    {
        $driver = auth()->user();

        abort_unless($driver->willing_to_drive, 403);

        BlockedPassenger::where('driver_id', $driver->id)
            ->where('passenger_id', $user->id)
            ->delete();

        return back()->with('success', "{$user->name} removed from your avoid list.");
    }
}
