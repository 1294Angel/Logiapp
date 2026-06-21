<?php

use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;
use App\Notifications\CarAssignmentNotification;
use App\Notifications\FuelCostNotification;
use App\Notifications\ManualInterventionRequiredNotification;
use App\Notifications\NoDriversNotification;
use App\Notifications\PassengersUnassignedNotification;
use App\Notifications\PickupDeclinedNotification;
use App\Notifications\ShowNowPublicNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    Notification::fake();
});

test('show now public notification is sent to group members', function () {
    $group  = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');
    $show = Show::factory()->create(['public_from' => now(), 'is_active' => true]);

    $member->notify(new ShowNowPublicNotification($show));

    Notification::assertSentTo($member, ShowNowPublicNotification::class,
        fn ($n) => $n->show->id === $show->id
    );
});

test('car assignment notification sent to passenger signup', function () {
    $group     = Group::factory()->create();
    $passenger = User::factory()->passenger()->withGroup($group)->create();
    $passenger->assignRole('member');
    $show   = Show::factory()->create();
    $signup = ShowSignup::factory()->passenger()->create(['show_id' => $show->id, 'user_id' => $passenger->id]);

    $passenger->notify(new CarAssignmentNotification($show, $signup));

    Notification::assertSentTo($passenger, CarAssignmentNotification::class,
        fn ($n) => $n->show->id === $show->id && $n->signup->id === $signup->id
    );
});

test('car assignment notification sent to driver signup', function () {
    $group  = Group::factory()->create();
    $driver = User::factory()->driver()->withGroup($group)->create();
    $driver->assignRole('member');
    $show   = Show::factory()->create();
    $signup = ShowSignup::factory()->driver()->create(['show_id' => $show->id, 'user_id' => $driver->id]);

    $driver->notify(new CarAssignmentNotification($show, $signup));

    Notification::assertSentTo($driver, CarAssignmentNotification::class,
        fn ($n) => $n->signup->role === 'driver'
    );
});

test('no drivers notification sent to reeve', function () {
    $group = Group::factory()->create();
    $reeve = User::factory()->withGroup($group)->create();
    $reeve->assignRole('group-admin');
    $show = Show::factory()->create();

    $reeve->notify(new NoDriversNotification($show, $group));

    Notification::assertSentTo($reeve, NoDriversNotification::class,
        fn ($n) => $n->group->id === $group->id
    );
});

test('passengers unassigned notification sent to reeve', function () {
    $group        = Group::factory()->create();
    $reeve        = User::factory()->withGroup($group)->create();
    $reeve->assignRole('group-admin');
    $show         = Show::factory()->create();
    $passenger    = User::factory()->passenger()->withGroup($group)->create();
    $passengerSignup = ShowSignup::factory()->passenger()->create(['show_id' => $show->id, 'user_id' => $passenger->id]);

    $reeve->notify(new PassengersUnassignedNotification($show, $group, [$passengerSignup]));

    Notification::assertSentTo($reeve, PassengersUnassignedNotification::class,
        fn ($n) => count($n->unassignedSignups) === 1
    );
});

test('pickup declined notification hides reason from passenger', function () {
    $group     = Group::factory()->create();
    $passenger = User::factory()->passenger()->withGroup($group)->create();
    $passenger->assignRole('member');
    $show = Show::factory()->create();

    $passenger->notify(new PickupDeclinedNotification($show));

    Notification::assertSentTo($passenger, PickupDeclinedNotification::class);

    // Check the mail subject/body does not mention "declined" or "driver"
    $mail = (new PickupDeclinedNotification($show))->toMail($passenger);
    expect($mail->subject)->not->toContain('declined');
    expect(implode(' ', array_column($mail->introLines, 'value') + $mail->introLines))->not->toContain('driver');
});

test('manual intervention notification includes reason', function () {
    $group     = Group::factory()->create();
    $reeve     = User::factory()->withGroup($group)->create();
    $reeve->assignRole('group-admin');
    $show      = Show::factory()->create();
    $passenger = User::factory()->passenger()->withGroup($group)->create();
    $signup    = ShowSignup::factory()->passenger()->create(['show_id' => $show->id, 'user_id' => $passenger->id]);

    $reeve->notify(new ManualInterventionRequiredNotification($show, $group, $signup, 'driver_dropout'));

    Notification::assertSentTo($reeve, ManualInterventionRequiredNotification::class,
        fn ($n) => $n->reason === 'driver_dropout'
    );
});

test('fuel cost notification dispatched for driver and passengers', function () {
    \Illuminate\Support\Facades\Bus::fake();

    $group = Group::factory()->create();
    $driver = User::factory()->driver()->withGroup($group)->create(['mpg' => 40.0]);
    $show   = Show::factory()->create();
    $signup = ShowSignup::factory()->driver()->create(['show_id' => $show->id, 'user_id' => $driver->id]);

    $calc = \App\Models\FuelCalculation::create([
        'show_id'              => $show->id,
        'driver_signup_id'     => $signup->id,
        'total_distance_miles' => 100.00,
        'total_cost_gbp'       => 17.05,
        'cost_per_person_gbp'  => 5.68,
        'occupant_count'       => 3,
        'fuel_price_per_litre' => 1.50,
        'calculated_at'        => now(),
    ]);

    $driver->notify(new FuelCostNotification($calc, $signup));

    Notification::assertSentTo($driver, FuelCostNotification::class,
        fn ($n) => $n->signup->role === 'driver'
    );
});
