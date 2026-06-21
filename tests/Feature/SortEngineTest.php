<?php

use App\Models\BlockedPassenger;
use App\Models\CarAssignment;
use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;
use App\Services\SortEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    $this->engine = new SortEngine();
});

function makeShowWithGroup(Group $group): Show
{
    $show = Show::factory()->create(['is_active' => true, 'public_from' => now()->subDay()]);
    $show->groups()->attach($group->id, ['enrolled_at' => now(), 'enrolled_by' => null]);
    return $show;
}

function makeDriverSignup(Show $show, User $driver): ShowSignup
{
    return ShowSignup::factory()->driver()->create([
        'show_id' => $show->id,
        'user_id' => $driver->id,
    ]);
}

function makePassengerSignup(Show $show, User $passenger): ShowSignup
{
    return ShowSignup::factory()->passenger()->create([
        'show_id' => $show->id,
        'user_id' => $passenger->id,
    ]);
}

test('basic sort assigns all passengers to driver with capacity', function () {
    $group = Group::factory()->create();
    $driver = User::factory()->driver()->withGroup($group)->create(['car_seats' => 4]);
    $p1 = User::factory()->passenger()->withGroup($group)->create();
    $p2 = User::factory()->passenger()->withGroup($group)->create();
    $p3 = User::factory()->passenger()->withGroup($group)->create();

    $show = makeShowWithGroup($group);
    makeDriverSignup($show, $driver);
    makePassengerSignup($show, $p1);
    makePassengerSignup($show, $p2);
    makePassengerSignup($show, $p3);

    $result = $this->engine->runForGroup($show, $group);

    expect($result->success)->toBeTrue();
    expect($result->assignedCount)->toBe(3);
    expect($result->unassignedCount)->toBe(0);
    expect(CarAssignment::where('show_id', $show->id)->count())->toBe(3);
});

test('insufficient seats leaves excess passengers unassigned', function () {
    $group = Group::factory()->create();
    $driver = User::factory()->driver()->withGroup($group)->create(['car_seats' => 2]);
    $p1 = User::factory()->passenger()->withGroup($group)->create();
    $p2 = User::factory()->passenger()->withGroup($group)->create();
    $p3 = User::factory()->passenger()->withGroup($group)->create();

    $show = makeShowWithGroup($group);
    makeDriverSignup($show, $driver);
    makePassengerSignup($show, $p1);
    makePassengerSignup($show, $p2);
    makePassengerSignup($show, $p3);

    $result = $this->engine->runForGroup($show, $group);

    expect($result->success)->toBeTrue();
    expect($result->assignedCount)->toBe(2);
    expect($result->unassignedCount)->toBe(1);
    expect(CarAssignment::where('show_id', $show->id)->count())->toBe(2);
});

test('blocked passenger is not assigned to driver who blocked them', function () {
    $group = Group::factory()->create();
    $driver = User::factory()->driver()->withGroup($group)->create(['car_seats' => 4]);
    $blockedPassenger = User::factory()->passenger()->withGroup($group)->create();
    $normalPassenger = User::factory()->passenger()->withGroup($group)->create();

    BlockedPassenger::create(['driver_id' => $driver->id, 'passenger_id' => $blockedPassenger->id]);

    $show = makeShowWithGroup($group);
    $driverSignup = makeDriverSignup($show, $driver);
    $blockedSignup = makePassengerSignup($show, $blockedPassenger);
    makePassengerSignup($show, $normalPassenger);

    $result = $this->engine->runForGroup($show, $group);

    expect($result->assignedCount)->toBe(1);
    expect($result->unassignedCount)->toBe(1);

    $this->assertDatabaseMissing('car_assignments', [
        'driver_signup_id'    => $driverSignup->id,
        'passenger_signup_id' => $blockedSignup->id,
    ]);
});

test('passenger with no eligible driver due to block stays unassigned', function () {
    $group = Group::factory()->create();
    $driver = User::factory()->driver()->withGroup($group)->create(['car_seats' => 4]);
    $passenger = User::factory()->passenger()->withGroup($group)->create();

    BlockedPassenger::create(['driver_id' => $driver->id, 'passenger_id' => $passenger->id]);

    $show = makeShowWithGroup($group);
    makeDriverSignup($show, $driver);
    $passengerSignup = makePassengerSignup($show, $passenger);

    $result = $this->engine->runForGroup($show, $group);

    expect($result->assignedCount)->toBe(0);
    expect($result->unassignedCount)->toBe(1);
    expect($result->unassignedSignups[0]->id)->toBe($passengerSignup->id);
});

test('no drivers results in failed group sort result', function () {
    $group = Group::factory()->create();
    $passenger = User::factory()->passenger()->withGroup($group)->create();

    $show = makeShowWithGroup($group);
    makePassengerSignup($show, $passenger);

    $result = $this->engine->runForGroup($show, $group);

    expect($result->success)->toBeFalse();
    expect($result->errorMessage)->toContain('No confirmed drivers');
    expect($result->assignedCount)->toBe(0);
    expect(CarAssignment::where('show_id', $show->id)->count())->toBe(0);
});

test('group isolation: each group only gets their own drivers and passengers', function () {
    $groupA = Group::factory()->create();
    $groupB = Group::factory()->create();

    $driverA = User::factory()->driver()->withGroup($groupA)->create(['car_seats' => 4]);
    $driverB = User::factory()->driver()->withGroup($groupB)->create(['car_seats' => 4]);
    $passengerA = User::factory()->passenger()->withGroup($groupA)->create();
    $passengerB = User::factory()->passenger()->withGroup($groupB)->create();

    $show = Show::factory()->create(['is_active' => true, 'public_from' => now()->subDay()]);
    $show->groups()->attach($groupA->id, ['enrolled_at' => now(), 'enrolled_by' => null]);
    $show->groups()->attach($groupB->id, ['enrolled_at' => now(), 'enrolled_by' => null]);

    $driverASignup = makeDriverSignup($show, $driverA);
    $driverBSignup = makeDriverSignup($show, $driverB);
    $passengerASignup = makePassengerSignup($show, $passengerA);
    $passengerBSignup = makePassengerSignup($show, $passengerB);

    $this->engine->runForShow($show);

    // Passenger A must be with driver A
    $this->assertDatabaseHas('car_assignments', [
        'driver_signup_id'    => $driverASignup->id,
        'passenger_signup_id' => $passengerASignup->id,
    ]);

    // Passenger B must be with driver B
    $this->assertDatabaseHas('car_assignments', [
        'driver_signup_id'    => $driverBSignup->id,
        'passenger_signup_id' => $passengerBSignup->id,
    ]);

    // Cross-group assignments must not exist
    $this->assertDatabaseMissing('car_assignments', [
        'driver_signup_id'    => $driverASignup->id,
        'passenger_signup_id' => $passengerBSignup->id,
    ]);
    $this->assertDatabaseMissing('car_assignments', [
        'driver_signup_id'    => $driverBSignup->id,
        'passenger_signup_id' => $passengerASignup->id,
    ]);
});

test('sort result errors list is populated when a group has no drivers', function () {
    $groupA = Group::factory()->create();
    $groupB = Group::factory()->create();

    $driverA = User::factory()->driver()->withGroup($groupA)->create(['car_seats' => 4]);
    $passengerA = User::factory()->passenger()->withGroup($groupA)->create();
    $passengerB = User::factory()->passenger()->withGroup($groupB)->create();

    $show = Show::factory()->create(['is_active' => true, 'public_from' => now()->subDay()]);
    $show->groups()->attach($groupA->id, ['enrolled_at' => now(), 'enrolled_by' => null]);
    $show->groups()->attach($groupB->id, ['enrolled_at' => now(), 'enrolled_by' => null]);

    makeDriverSignup($show, $driverA);
    makePassengerSignup($show, $passengerA);
    makePassengerSignup($show, $passengerB);

    $result = $this->engine->runForShow($show);

    expect($result->hasErrors)->toBeTrue();
    expect($result->errors)->toHaveCount(1);
});

test('mini re-sort assigns displaced passenger to a driver with remaining capacity', function () {
    $group = Group::factory()->create();
    $driver1 = User::factory()->driver()->withGroup($group)->create(['car_seats' => 1]);
    $driver2 = User::factory()->driver()->withGroup($group)->create(['car_seats' => 4]);
    $passenger = User::factory()->passenger()->withGroup($group)->create();

    $show = makeShowWithGroup($group);
    $driver1Signup = makeDriverSignup($show, $driver1);
    $driver2Signup = makeDriverSignup($show, $driver2);
    $passengerSignup = makePassengerSignup($show, $passenger);

    // Manually create an assignment and then remove the driver to simulate dropout
    CarAssignment::create([
        'show_id'             => $show->id,
        'driver_signup_id'    => $driver1Signup->id,
        'passenger_signup_id' => $passengerSignup->id,
        'pickup_location_id'  => null,
        'pickup_status'       => 'pending',
        'sort_run_at'         => now(),
    ]);

    // Driver 1 drops out - remove their signup status
    $driver1Signup->update(['status' => 'cancelled']);

    // miniReSort should find driver 2 and assign the passenger
    $success = $this->engine->miniReSort($show, $group, $passengerSignup);

    expect($success)->toBeTrue();
    $this->assertDatabaseHas('car_assignments', [
        'show_id'             => $show->id,
        'driver_signup_id'    => $driver2Signup->id,
        'passenger_signup_id' => $passengerSignup->id,
    ]);
});

test('mini re-sort returns false when no driver has remaining capacity', function () {
    $group = Group::factory()->create();
    $driver = User::factory()->driver()->withGroup($group)->create(['car_seats' => 1]);
    $existingPassenger = User::factory()->passenger()->withGroup($group)->create();
    $displacedPassenger = User::factory()->passenger()->withGroup($group)->create();

    $show = makeShowWithGroup($group);
    $driverSignup = makeDriverSignup($show, $driver);
    makePassengerSignup($show, $existingPassenger);
    $displacedSignup = makePassengerSignup($show, $displacedPassenger);

    $existingSignup = ShowSignup::where('user_id', $existingPassenger->id)->first();

    // Fill the only driver's seat
    CarAssignment::create([
        'show_id'             => $show->id,
        'driver_signup_id'    => $driverSignup->id,
        'passenger_signup_id' => $existingSignup->id,
        'pickup_location_id'  => null,
        'pickup_status'       => 'pending',
        'sort_run_at'         => now(),
    ]);

    $success = $this->engine->miniReSort($show, $group, $displacedSignup);

    expect($success)->toBeFalse();
    expect(CarAssignment::where('passenger_signup_id', $displacedSignup->id)->count())->toBe(0);
});

test('sort is idempotent: running twice produces the same assignment count', function () {
    $group = Group::factory()->create();
    $driver = User::factory()->driver()->withGroup($group)->create(['car_seats' => 4]);
    $p1 = User::factory()->passenger()->withGroup($group)->create();
    $p2 = User::factory()->passenger()->withGroup($group)->create();

    $show = makeShowWithGroup($group);
    makeDriverSignup($show, $driver);
    makePassengerSignup($show, $p1);
    makePassengerSignup($show, $p2);

    $this->engine->runForGroup($show, $group);
    $countAfterFirst = CarAssignment::where('show_id', $show->id)->count();

    $this->engine->runForGroup($show, $group);
    $countAfterSecond = CarAssignment::where('show_id', $show->id)->count();

    expect($countAfterSecond)->toBe($countAfterFirst)->toBe(2);
});

test('driver with most seats is prioritised and fills first', function () {
    $group = Group::factory()->create();
    $smallDriver = User::factory()->driver()->withGroup($group)->create(['car_seats' => 1]);
    $bigDriver = User::factory()->driver()->withGroup($group)->create(['car_seats' => 4]);

    $passengers = User::factory()->passenger()->withGroup($group)->count(3)->create();

    $show = makeShowWithGroup($group);
    $smallSignup = makeDriverSignup($show, $smallDriver);
    $bigSignup = makeDriverSignup($show, $bigDriver);

    foreach ($passengers as $p) {
        makePassengerSignup($show, $p);
    }

    $result = $this->engine->runForGroup($show, $group);

    // All 3 should be assigned across the two drivers (1 + 2 from bigDriver with 4 seats, or some combination)
    expect($result->assignedCount)->toBe(3);
    expect($result->unassignedCount)->toBe(0);

    // The big driver should have more passengers than the small driver (sorted by desc car_seats)
    $bigAssigned = CarAssignment::where('show_id', $show->id)
        ->where('driver_signup_id', $bigSignup->id)
        ->count();
    $smallAssigned = CarAssignment::where('show_id', $show->id)
        ->where('driver_signup_id', $smallSignup->id)
        ->count();

    expect($bigAssigned)->toBeGreaterThan(0);
    expect($smallAssigned + $bigAssigned)->toBe(3);
    expect($bigAssigned)->toBeGreaterThanOrEqual($smallAssigned);
});
