<?php

use App\Models\CarAssignment;
use App\Models\FuelCalculation;
use App\Models\Group;
use App\Models\PickupLocation;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;
use App\Services\FuelCostService;
use App\Services\RoutingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    Bus::fake();
});

function makeFuelSetup(): array
{
    $group = Group::factory()->create();
    $show  = Show::factory()->create(['is_active' => true, 'location_address' => 'Test Venue, London']);

    $driver = User::factory()->driver()->withGroup($group)->create(['mpg' => 40.0]);
    $p1     = User::factory()->passenger()->withGroup($group)->create();
    $p2     = User::factory()->passenger()->withGroup($group)->create();

    PickupLocation::factory()->create(['user_id' => $driver->id, 'is_default' => true, 'address' => 'Driver St, Derby']);
    $pickup1 = PickupLocation::factory()->create(['user_id' => $p1->id, 'is_default' => true, 'address' => 'Passenger1 Rd, Nottingham']);
    $pickup2 = PickupLocation::factory()->create(['user_id' => $p2->id, 'is_default' => true, 'address' => 'Passenger2 Ave, Leicester']);

    $driverSignup = ShowSignup::factory()->driver()->create(['show_id' => $show->id, 'user_id' => $driver->id]);
    $p1Signup     = ShowSignup::factory()->passenger()->create(['show_id' => $show->id, 'user_id' => $p1->id, 'pickup_location_id' => $pickup1->id]);
    $p2Signup     = ShowSignup::factory()->passenger()->create(['show_id' => $show->id, 'user_id' => $p2->id, 'pickup_location_id' => $pickup2->id]);

    return compact('show', 'driver', 'driverSignup', 'p1Signup', 'p2Signup');
}

function fakeRouting(float $miles = 100.0): RoutingService
{
    $mock = Mockery::mock(RoutingService::class);
    $mock->shouldReceive('buildDriverRoute')->andReturn([
        'total_distance_miles'   => $miles,
        'total_duration_minutes' => $miles * 0.8,
    ]);
    app()->instance(RoutingService::class, $mock);
    return $mock;
}

test('fuel cost is calculated correctly for driver and two passengers', function () {
    $data = makeFuelSetup();
    fakeRouting(100.0);

    $service = app(FuelCostService::class);
    $result  = $service->calculate($data['driverSignup'], [$data['p1Signup'], $data['p2Signup']]);

    // 100 miles at 40 MPG = 2.5 gallons = 11.365 litres × £1.50 = £17.05; /3 occupants = ~£5.68
    expect($result)->not->toBeNull();
    expect($result->total_distance_miles)->toBe('100.00');
    expect($result->occupant_count)->toBe(3);
    expect((float) $result->total_cost_gbp)->toBeGreaterThan(15.0)->toBeLessThan(20.0);
    expect((float) $result->cost_per_person_gbp)->toBeGreaterThan(4.0)->toBeLessThan(8.0);
});

test('fuel cost is split equally among all occupants', function () {
    $data = makeFuelSetup();
    fakeRouting(120.0);

    $service = app(FuelCostService::class);
    $result  = $service->calculate($data['driverSignup'], [$data['p1Signup'], $data['p2Signup']]);

    expect($result)->not->toBeNull();

    // Each passenger share should equal cost_per_person_gbp
    $shares = $result->passengerShares;
    expect($shares)->toHaveCount(2);

    foreach ($shares as $share) {
        expect((float) $share->share_gbp)->toBe((float) $result->cost_per_person_gbp);
    }
});

test('fuel calculation returns null when driver has no MPG set', function () {
    $group  = Group::factory()->create();
    $show   = Show::factory()->create(['location_address' => 'Venue']);
    $driver = User::factory()->driver()->withGroup($group)->create(['mpg' => null]);

    $driverSignup = ShowSignup::factory()->driver()->create(['show_id' => $show->id, 'user_id' => $driver->id]);

    fakeRouting(100.0);

    $service = app(FuelCostService::class);
    $result  = $service->calculate($driverSignup, []);

    expect($result)->toBeNull();
    expect(FuelCalculation::count())->toBe(0);
});

test('fuel calculation returns null when routing service fails', function () {
    $data = makeFuelSetup();

    $mock = Mockery::mock(RoutingService::class);
    $mock->shouldReceive('buildDriverRoute')->andReturn(null);
    app()->instance(RoutingService::class, $mock);

    $service = app(FuelCostService::class);
    $result  = $service->calculate($data['driverSignup'], [$data['p1Signup']]);

    expect($result)->toBeNull();
    expect(FuelCalculation::count())->toBe(0);
});

test('recalculating fuel for same driver updates existing record', function () {
    $data = makeFuelSetup();

    fakeRouting(100.0);
    $service = app(FuelCostService::class);
    $service->calculate($data['driverSignup'], [$data['p1Signup'], $data['p2Signup']]);

    expect(FuelCalculation::count())->toBe(1);

    fakeRouting(150.0);
    $service = app(FuelCostService::class);
    $service->calculate($data['driverSignup'], [$data['p1Signup'], $data['p2Signup']]);

    expect(FuelCalculation::count())->toBe(1);
    expect((float) FuelCalculation::first()->total_distance_miles)->toBe(150.0);
});
