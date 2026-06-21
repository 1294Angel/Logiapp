<?php

namespace App\Services;

use App\Models\BlockedPassenger;
use App\Models\CarAssignment;
use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SortEngine
{
    public function runForShow(Show $show): SortResult
    {
        $result = new SortResult();

        $enrolledGroupIds = $show->showGroups()
            ->whereNotNull('enrolled_at')
            ->pluck('group_id');

        $groups = Group::whereIn('id', $enrolledGroupIds)->get();

        foreach ($groups as $group) {
            $groupResult = $this->runForGroup($show, $group);
            $result->groupResults[$group->id] = $groupResult;

            if (! $groupResult->success) {
                $result->hasErrors = true;
                $result->errors[] = "Group {$group->name}: {$groupResult->errorMessage}";
            }
        }

        return $result;
    }

    public function runForGroup(Show $show, Group $group): GroupSortResult
    {
        $drivers = $show->signups()
            ->where('status', 'confirmed')
            ->where('role', 'driver')
            ->whereHas('user', fn ($q) => $q->where('group_id', $group->id)
                ->whereDoesntHave('roles', fn ($r) => $r->where('exclude_from_sort', true)))
            ->with(['user.pickupLocations' => fn ($q) => $q->where('is_default', true)])
            ->get()
            ->sortByDesc(fn ($s) => $s->user->car_seats ?? 0)
            ->values();

        $passengers = $show->signups()
            ->where('status', 'confirmed')
            ->where('role', 'passenger')
            ->whereHas('user', fn ($q) => $q->where('group_id', $group->id)
                ->whereDoesntHave('roles', fn ($r) => $r->where('exclude_from_sort', true)))
            ->with(['pickupLocation'])
            ->get();

        if ($drivers->isEmpty()) {
            return new GroupSortResult(
                group: $group,
                success: false,
                errorMessage: 'No confirmed drivers for this group.',
                unassignedCount: $passengers->count(),
                unassignedSignups: $passengers->all(),
            );
        }

        // Assert no cross-group assignments are possible
        foreach ($drivers as $driver) {
            if ($driver->user->group_id !== $group->id) {
                throw new RuntimeException("Cross-group driver detected: signup #{$driver->id} belongs to group {$driver->user->group_id}, expected {$group->id}");
            }
        }
        foreach ($passengers as $passenger) {
            if ($passenger->user->group_id !== $group->id) {
                throw new RuntimeException("Cross-group passenger detected: signup #{$passenger->id} belongs to group {$passenger->user->group_id}, expected {$group->id}");
            }
        }

        // Delete existing assignments for this show+group
        $driverSignupIds = $drivers->pluck('id');
        CarAssignment::where('show_id', $show->id)
            ->whereIn('driver_signup_id', $driverSignupIds)
            ->delete();

        // Build blocked passenger map: driver_user_id => [passenger_user_id, ...]
        $driverUserIds = $drivers->pluck('user_id');
        $blockedMap = BlockedPassenger::whereIn('driver_id', $driverUserIds)
            ->get()
            ->groupBy('driver_id')
            ->map(fn ($rows) => $rows->pluck('passenger_id')->all());

        // Track remaining capacity per driver signup id
        $capacity = $drivers->mapWithKeys(fn ($d) => [$d->id => $d->user->car_seats ?? 4])->toArray();

        // Get show venue lat/lng for distance scoring
        $venueLat = (float) $show->lat;
        $venueLng = (float) $show->lng;

        $assigned = [];
        $unassigned = [];

        foreach ($passengers as $passenger) {
            $eligibleDrivers = $drivers->filter(function ($driver) use ($capacity, $blockedMap, $passenger) {
                if (($capacity[$driver->id] ?? 0) <= 0) {
                    return false;
                }

                $blockedPassengerIds = $blockedMap[$driver->user_id] ?? [];
                if (in_array($passenger->user_id, $blockedPassengerIds)) {
                    return false;
                }

                return true;
            });

            if ($eligibleDrivers->isEmpty()) {
                $unassigned[] = $passenger;
                continue;
            }

            $bestDriver = $this->scoreBestDriver($eligibleDrivers, $passenger, $venueLat, $venueLng);

            $assigned[] = [
                'show_id'            => $show->id,
                'driver_signup_id'   => $bestDriver->id,
                'passenger_signup_id'=> $passenger->id,
                'pickup_location_id' => $passenger->pickup_location_id,
                'pickup_status'      => 'pending',
                'sort_run_at'        => now(),
                'created_at'         => now(),
                'updated_at'         => now(),
            ];

            $capacity[$bestDriver->id]--;
        }

        // Bulk insert assignments
        if (! empty($assigned)) {
            DB::table('car_assignments')->insert($assigned);
        }

        return new GroupSortResult(
            group: $group,
            assignedCount: count($assigned),
            unassignedCount: count($unassigned),
            unassignedSignups: $unassigned,
            success: true,
        );
    }

    public function miniReSort(Show $show, Group $group, ShowSignup $affectedPassengerSignup): bool
    {
        // Delete existing assignment for this passenger
        CarAssignment::where('show_id', $show->id)
            ->where('passenger_signup_id', $affectedPassengerSignup->id)
            ->delete();

        $affectedPassengerSignup->load('pickupLocation');

        // Find drivers still active for this show+group with remaining capacity
        $drivers = $show->signups()
            ->where('status', 'confirmed')
            ->where('role', 'driver')
            ->whereHas('user', fn ($q) => $q->where('group_id', $group->id))
            ->with('user')
            ->get();

        // Calculate used capacity per driver
        $usedCapacity = CarAssignment::where('show_id', $show->id)
            ->whereIn('driver_signup_id', $drivers->pluck('id'))
            ->selectRaw('driver_signup_id, count(*) as cnt')
            ->groupBy('driver_signup_id')
            ->pluck('cnt', 'driver_signup_id');

        $driverUserIds = $drivers->pluck('user_id');
        $blockedMap = BlockedPassenger::whereIn('driver_id', $driverUserIds)
            ->get()
            ->groupBy('driver_id')
            ->map(fn ($rows) => $rows->pluck('passenger_id')->all());

        $eligibleDrivers = $drivers->filter(function ($driver) use ($usedCapacity, $blockedMap, $affectedPassengerSignup) {
            $used = $usedCapacity[$driver->id] ?? 0;
            $remaining = ($driver->user->car_seats ?? 4) - $used;

            if ($remaining <= 0) {
                return false;
            }

            $blockedPassengerIds = $blockedMap[$driver->user_id] ?? [];
            if (in_array($affectedPassengerSignup->user_id, $blockedPassengerIds)) {
                return false;
            }

            return true;
        });

        if ($eligibleDrivers->isEmpty()) {
            return false;
        }

        $venueLat = (float) $show->lat;
        $venueLng = (float) $show->lng;

        $bestDriver = $this->scoreBestDriver($eligibleDrivers, $affectedPassengerSignup, $venueLat, $venueLng);

        CarAssignment::create([
            'show_id'             => $show->id,
            'driver_signup_id'    => $bestDriver->id,
            'passenger_signup_id' => $affectedPassengerSignup->id,
            'pickup_location_id'  => $affectedPassengerSignup->pickup_location_id,
            'pickup_status'       => 'pending',
            'sort_run_at'         => now(),
        ]);

        $affectedPassengerSignup->update(['needs_re_sort' => false]);

        return true;
    }

    private function scoreBestDriver(Collection $drivers, ShowSignup $passenger, float $venueLat, float $venueLng): ShowSignup
    {
        $passengerLat = $passenger->pickupLocation?->lat ? (float) $passenger->pickupLocation->lat : null;
        $passengerLng = $passenger->pickupLocation?->lng ? (float) $passenger->pickupLocation->lng : null;

        return $drivers->sortBy(function ($driver) use ($passengerLat, $passengerLng, $venueLat, $venueLng) {
            if ($passengerLat === null || $passengerLng === null) {
                return 999;
            }

            $driverLocation = $driver->user->pickupLocations->first();
            if (! $driverLocation || ! $driverLocation->lat) {
                return 500;
            }

            $driverLat = (float) $driverLocation->lat;
            $driverLng = (float) $driverLocation->lng;

            // Haversine distance: driver home → passenger pickup
            $detour = $this->haversineKm($driverLat, $driverLng, $passengerLat, $passengerLng);

            // Add distance passenger → venue as route contribution
            $toVenue = $venueLat && $venueLng
                ? $this->haversineKm($passengerLat, $passengerLng, $venueLat, $venueLng)
                : 0;

            return $detour + ($toVenue * 0.1);
        })->first();
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
