<?php

namespace App\Http\Controllers\Member;

use App\Actions\EraseUserData;
use App\Http\Controllers\Controller;
use App\Models\BlockedPassenger;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function show()
    {
        $user = auth()->user()->load('pickupLocations', 'showSignups.show', 'blockedPassengers.passenger');

        $pastSignups = $user->showSignups
            ->filter(fn ($s) => $s->show && $s->show->end_date->isPast() && $s->status !== 'cancelled')
            ->sortByDesc(fn ($s) => $s->show->start_date);

        $blockedIds = $user->blockedPassengers->pluck('passenger_id');

        // orderBy('name') is meaningless on an encrypted column; sort in PHP after decryption
        $groupMembers = $user->group_id
            ? User::where('group_id', $user->group_id)
                ->where('id', '!=', $user->id)
                ->whereNotIn('id', $blockedIds)
                ->where('is_active', true)
                ->whereDoesntHave('roles', fn ($q) => $q->where('exclude_from_sort', true))
                ->get(['id', 'name'])
                ->sortBy('name')
                ->values()
            : collect();

        $groups = Group::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('member.account.show', compact('user', 'pastSignups', 'groupMembers', 'groups'));
    }

    public function export()
    {
        $user = auth()->user()->load('pickupLocations', 'showSignups.show', 'blockedPassengers.passenger');

        $data = [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'name'             => $user->name,
                'email'            => $user->email,
                'username'         => $user->username,
                'willing_to_drive' => $user->willing_to_drive,
                'car_seats'        => $user->car_seats,
                'mpg'              => $user->mpg,
                'registered_at'    => $user->created_at->toIso8601String(),
            ],
            'pickup_locations' => $user->pickupLocations->map(fn ($loc) => [
                'label'      => $loc->label,
                'address'    => $loc->address,
                'is_default' => $loc->is_default,
            ])->values(),
            'show_history' => $user->showSignups->map(fn ($s) => [
                'show'   => $s->show?->name,
                'date'   => $s->show?->start_date?->toDateString(),
                'role'   => $s->role,
                'status' => $s->status,
            ])->values(),
            'blocked_passengers' => $user->blockedPassengers->map(fn ($b) => [
                'name' => $b->passenger?->name,
            ])->values(),
        ];

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="my-data-' . now()->format('Y-m-d') . '.json"',
        ], JSON_PRETTY_PRINT);
    }

    public function destroy(Request $request)
    {
        $user = auth()->user();

        (new EraseUserData)($user);
        $user->delete();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Your account and personal data have been permanently deleted.');
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'group_id'         => ['required', Rule::exists('groups', 'id')->where('is_active', true)],
            'willing_to_drive' => ['boolean'],
            'car_seats'        => ['nullable', 'integer', 'min:1', 'max:' . setting('max_car_seats', 20)],
            'mpg'              => ['nullable', 'numeric', 'min:1', 'max:' . setting('max_mpg', 200)],
        ]);

        $data['willing_to_drive'] = $request->boolean('willing_to_drive');

        // Clear driving details if no longer willing to drive
        if (! $data['willing_to_drive']) {
            $data['car_seats'] = null;
            $data['mpg'] = null;
        }

        $groupChanged = (int) $data['group_id'] !== (int) $user->group_id;

        $user->update($data);

        if ($groupChanged) {
            $user->blockedPassengers()->delete();
        }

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
