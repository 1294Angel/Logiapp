<?php

use App\Models\Group;
use App\Models\PickupLocation;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
});

function makeEnrolledShow(Group $group, array $showAttrs = []): Show
{
    $show = Show::factory()->create(array_merge(['public_from' => now()->subDay(), 'is_active' => true], $showAttrs));
    $show->groups()->attach($group->id, ['enrolled_at' => now(), 'enrolled_by' => null]);
    return $show;
}

test('member can sign up as driver', function () {
    $group = Group::factory()->create();
    $member = User::factory()->driver()->withGroup($group)->create();
    $member->assignRole('member');

    $show = makeEnrolledShow($group);

    $this->actingAs($member)
        ->post(route('member.shows.signup.store', $show), ['role' => 'driver'])
        ->assertRedirect(route('member.shows.show', $show));

    $this->assertDatabaseHas('show_signups', [
        'show_id' => $show->id,
        'user_id' => $member->id,
        'role'    => 'driver',
    ]);
});

test('member can sign up as passenger with a pickup location', function () {
    $group = Group::factory()->create();
    $member = User::factory()->passenger()->withGroup($group)->create();
    $member->assignRole('member');

    $location = PickupLocation::factory()->create(['user_id' => $member->id, 'is_default' => true]);
    $show = makeEnrolledShow($group);

    $this->actingAs($member)
        ->post(route('member.shows.signup.store', $show), [
            'role'               => 'passenger',
            'pickup_location_id' => $location->id,
        ])
        ->assertRedirect(route('member.shows.show', $show));

    $this->assertDatabaseHas('show_signups', [
        'show_id'            => $show->id,
        'user_id'            => $member->id,
        'role'               => 'passenger',
        'pickup_location_id' => $location->id,
    ]);
});

test('member cannot sign up twice', function () {
    $group = Group::factory()->create();
    $member = User::factory()->passenger()->withGroup($group)->create();
    $member->assignRole('member');

    $show = makeEnrolledShow($group);

    ShowSignup::factory()->create(['show_id' => $show->id, 'user_id' => $member->id]);

    $this->actingAs($member)
        ->post(route('member.shows.signup.store', $show), ['role' => 'passenger'])
        ->assertRedirect(route('member.shows.show', $show))
        ->assertSessionHas('info');

    $this->assertCount(1, ShowSignup::where('show_id', $show->id)->where('user_id', $member->id)->get());
});

test('member cannot sign up if group is not enrolled', function () {
    $groupA = Group::factory()->create();
    $groupB = Group::factory()->create();
    $member = User::factory()->withGroup($groupB)->create();
    $member->assignRole('member');

    $show = makeEnrolledShow($groupA);

    $this->actingAs($member)
        ->post(route('member.shows.signup.store', $show), ['role' => 'passenger'])
        ->assertStatus(404);
});

test('member cannot sign up if show is not yet public', function () {
    $group = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');

    $show = makeEnrolledShow($group, ['public_from' => now()->addDay()]);

    $this->actingAs($member)
        ->post(route('member.shows.signup.store', $show), ['role' => 'passenger'])
        ->assertStatus(404);
});

test('member can cancel signup before 1 week out', function () {
    $group = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');

    $show = makeEnrolledShow($group, ['start_date' => now()->addMonths(2)->toDateString()]);
    ShowSignup::factory()->create(['show_id' => $show->id, 'user_id' => $member->id, 'role' => 'passenger', 'status' => 'pending']);

    $this->actingAs($member)
        ->delete(route('member.shows.signup.destroy', $show))
        ->assertRedirect(route('member.shows.show', $show));

    $this->assertDatabaseHas('show_signups', [
        'show_id' => $show->id,
        'user_id' => $member->id,
        'status'  => 'cancelled',
    ]);
});

test('member cannot cancel signup within 1 week', function () {
    $group = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');

    $show = makeEnrolledShow($group, ['start_date' => now()->addDays(5)->toDateString()]);
    ShowSignup::factory()->create(['show_id' => $show->id, 'user_id' => $member->id, 'role' => 'passenger', 'status' => 'pending']);

    $this->actingAs($member)
        ->delete(route('member.shows.signup.destroy', $show))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseMissing('show_signups', ['show_id' => $show->id, 'user_id' => $member->id, 'status' => 'cancelled']);
});

test('driver without car details cannot sign up as driver', function () {
    $group = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create(['willing_to_drive' => false, 'car_seats' => null]);
    $member->assignRole('member');

    $show = makeEnrolledShow($group);

    $this->actingAs($member)
        ->post(route('member.shows.signup.store', $show), ['role' => 'driver'])
        ->assertRedirect()
        ->assertSessionHas('error');
});
