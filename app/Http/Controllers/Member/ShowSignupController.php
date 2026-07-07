<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Jobs\MiniReSortJob;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\TentSpaceOffer;
use App\Models\User;
use App\Notifications\DriverDropoutPostSortNotification;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class ShowSignupController extends Controller
{
    public function create(Show $show)
    {
        $user = auth()->user();

        abort_unless(
            $show->public_from <= now() && $show->is_active &&
            $show->showGroups()->where('group_id', $user->group_id)->whereNotNull('enrolled_at')->exists(),
            404
        );

        // Already signed up — redirect to their existing signup
        $existing = $show->signups()->where('user_id', $user->id)->first();
        if ($existing) {
            return redirect()->route('member.shows.show', $show)
                ->with('info', 'You are already signed up for this show.');
        }

        $pickupLocations = $user->pickupLocations()->orderByDesc('is_default')->orderBy('label')->get();

        return view('member.shows.signup', compact('show', 'pickupLocations'));
    }

    public function store(Request $request, Show $show)
    {
        $user = auth()->user();

        abort_unless(
            $show->public_from <= now() && $show->is_active &&
            $show->showGroups()->where('group_id', $user->group_id)->whereNotNull('enrolled_at')->exists(),
            404
        );

        if ($show->signups()->where('user_id', $user->id)->exists()) {
            return redirect()->route('member.shows.show', $show)
                ->with('info', 'You are already signed up for this show.');
        }

        $request->validate([
            'role'                   => ['required', 'in:driver,passenger'],
            'car_seats_override'     => ['nullable', 'integer', 'min:1', 'max:' . setting('max_car_seats', 20)],
            'notes'                  => ['nullable', 'string', 'max:' . setting('max_notes_length', 500)],
            'tent_spaces_available'  => ['nullable', 'integer', 'min:0'],
            'needs_tent_space'       => ['boolean'],
            'pickup_location_id'     => ['nullable', 'exists:pickup_locations,id'],
            'new_location_label'     => ['nullable', 'string', 'max:100'],
            'new_location_address'   => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->role === 'driver') {
            if (! $user->willing_to_drive || ! $user->car_seats) {
                return back()->with('error', 'Your profile doesn\'t have driving details set. Please update your account before signing up as a driver.');
            }
        }

        $pickupLocationId = null;

        if ($request->role === 'passenger') {
            // Handle inline new pickup location
            if ($request->filled('new_location_label') && $request->filled('new_location_address')) {
                $newLocation = $user->pickupLocations()->create([
                    'label'      => $request->new_location_label,
                    'address'    => $request->new_location_address,
                    'is_default' => false,
                ]);
                $pickupLocationId = $newLocation->id;
            } elseif ($request->filled('pickup_location_id')) {
                // Ensure the pickup location belongs to this user
                abort_unless(
                    $user->pickupLocations()->where('id', $request->pickup_location_id)->exists(),
                    403
                );
                $pickupLocationId = $request->pickup_location_id;
            }
        }

        $tentSpaces = (int) $request->input('tent_spaces_available', 0);

        $signup = ShowSignup::create([
            'show_id'               => $show->id,
            'user_id'               => $user->id,
            'role'                  => $request->role,
            'pickup_location_id'    => $pickupLocationId,
            'car_seats_override'    => $request->role === 'driver' ? $request->input('car_seats_override') : null,
            'needs_tent_space'      => $request->boolean('needs_tent_space'),
            'tent_spaces_available' => $tentSpaces,
            'notes'                 => $request->input('notes') ?: null,
            'status'                => 'pending',
        ]);

        if ($tentSpaces > 0) {
            TentSpaceOffer::create([
                'show_id'            => $show->id,
                'offering_signup_id' => $signup->id,
                'spaces_offered'     => $tentSpaces,
                'spaces_taken'       => 0,
                'status'             => 'available',
            ]);
        }

        return redirect()->route('member.shows.show', $show)
            ->with('success', 'You are signed up for ' . $show->name . '!');
    }

    public function edit(Show $show)
    {
        $user = auth()->user();
        $signup = $show->signups()->where('user_id', $user->id)->where('status', '!=', 'cancelled')->firstOrFail();

        abort_unless($show->start_date->isAfter(now()->addDays(setting('signup_cutoff_days', 7))), 403);

        return view('member.shows.signup-edit', compact('show', 'signup'));
    }

    public function update(Request $request, Show $show)
    {
        $user = auth()->user();
        $signup = $show->signups()->where('user_id', $user->id)->where('status', '!=', 'cancelled')->firstOrFail();

        abort_unless($show->start_date->isAfter(now()->addDays(setting('signup_cutoff_days', 7))), 403);

        $request->validate([
            'needs_tent_space'      => ['boolean'],
            'tent_spaces_available' => ['nullable', 'integer', 'min:0'],
            'car_seats_override'    => ['nullable', 'integer', 'min:1', 'max:' . setting('max_car_seats', 20)],
            'notes'                 => ['nullable', 'string', 'max:' . setting('max_notes_length', 500)],
        ]);

        $tentSpaces = (int) $request->input('tent_spaces_available', 0);
        $oldTentSpaces = $signup->tent_spaces_available;

        $updateData = [
            'needs_tent_space'      => $request->boolean('needs_tent_space'),
            'tent_spaces_available' => $tentSpaces,
            'notes'                 => $request->input('notes') ?: null,
        ];

        if ($signup->role === 'driver') {
            $updateData['car_seats_override'] = $request->input('car_seats_override');
        }

        $signup->update($updateData);

        // Sync tent space offer record
        if ($tentSpaces > 0) {
            $signup->tentSpaceOffer()->updateOrCreate(
                ['offering_signup_id' => $signup->id],
                [
                    'show_id'        => $show->id,
                    'spaces_offered' => $tentSpaces,
                    'status'         => 'available',
                ]
            );
        } elseif ($oldTentSpaces > 0) {
            $signup->tentSpaceOffer()->delete();
        }

        return redirect()->route('member.shows.show', $show)
            ->with('success', 'Sign-up details updated.');
    }

    public function destroy(Show $show)
    {
        $user = auth()->user();

        $signup = $show->signups()->where('user_id', $user->id)->firstOrFail();

        if (! $show->start_date->isAfter(now()->addDays(setting('signup_cutoff_days', 7)))) {
            $msg = setting('signup_locked_message', 'Sign-ups are locked {days} days before the show. Contact your {role} to make changes.');
            $msg = str_replace(['{days}', '{role}'], [setting('signup_cutoff_days', 7), setting('email_contact_role', 'Group Reeve')], $msg);
            return back()->with('error', $msg);
        }

        $sortHasRun = $signup->role === 'driver' && $signup->passengerAssignments()->exists();

        $signup->update(['status' => 'cancelled']);

        // Remove tent space offer when cancelling
        $signup->tentSpaceOffer()->delete();

        if ($sortHasRun) {
            // Find all passengers assigned to this driver, flag them for re-sort, dispatch mini re-sort
            $affectedAssignments = $signup->passengerAssignments()
                ->with(['passengerSignup.user.group'])
                ->get();

            foreach ($affectedAssignments as $assignment) {
                $passengerSignup = $assignment->passengerSignup;
                if (! $passengerSignup) {
                    continue;
                }

                $passengerSignup->update(['needs_re_sort' => true, 'status' => 'confirmed']);

                $group = $passengerSignup->user?->group;
                if ($group) {
                    MiniReSortJob::dispatch($show, $group, $passengerSignup);
                }
            }

            // Notify the Reeve of the driver dropout
            if ($affectedAssignments->isNotEmpty()) {
                $firstGroup = $affectedAssignments->first()?->passengerSignup?->user?->group;
                if ($firstGroup) {
                    $reeves = User::role('group-admin')->where('group_id', $firstGroup->id)->get();
                    if ($reeves->isEmpty()) {
                        $reeves = User::role(['super-admin', 'admin'])->get();
                    }
                    if ($reeves->isNotEmpty()) {
                        Notification::send($reeves, new DriverDropoutPostSortNotification(
                            $show,
                            $user,
                            $affectedAssignments->count(),
                        ));
                    }
                }
            }

            AuditService::log('driver.cancelled_post_sort', $signup, [
                'show_id'          => $show->id,
                'driver_signup_id' => $signup->id,
                'affected_count'   => $affectedAssignments->count(),
            ]);
        }

        return redirect()->route('member.shows.show', $show)
            ->with('success', 'Your sign-up has been cancelled.');
    }
}
