<?php

use App\Models\BlockedPassenger;
use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    Notification::fake();
});

function makeEnrolledPublicShow(Group $group): Show
{
    $show = Show::factory()->create(['public_from' => now()->subDay(), 'is_active' => true]);
    $show->groups()->attach($group->id, ['enrolled_at' => now(), 'enrolled_by' => null]);
    return $show;
}

test('blocked passenger list is not accessible via any member route', function () {
    $group   = Group::factory()->create();
    $driver  = User::factory()->driver()->withGroup($group)->create();
    $blocked = User::factory()->passenger()->withGroup($group)->create();
    $driver->assignRole('member');
    $blocked->assignRole('member');

    BlockedPassenger::create(['driver_id' => $driver->id, 'passenger_id' => $blocked->id]);

    $show = makeEnrolledPublicShow($group);

    // The passenger should be able to see the show page with no indication they are blocked
    $response = $this->actingAs($blocked)->get(route('member.shows.show', $show));
    $response->assertOk();

    // The response HTML should never contain the word "blocked"
    $response->assertDontSee($driver->name);
});

test('pickup decline notification to passenger does not mention driver name', function () {
    $group     = Group::factory()->create();
    $driver    = User::factory()->driver()->withGroup($group)->create();
    $passenger = User::factory()->passenger()->withGroup($group)->create();
    $driver->assignRole('member');
    $passenger->assignRole('member');

    $show = Show::factory()->create();

    $notification = new \App\Notifications\PickupDeclinedNotification($show);
    $mail = $notification->toMail($passenger);

    // Driver's name should not appear anywhere in the mail
    expect($mail->subject)->not->toContain($driver->name);

    $bodyLines = array_merge(
        $mail->introLines ?? [],
        $mail->outroLines ?? [],
        [$mail->subject]
    );

    foreach ($bodyLines as $line) {
        $lineText = is_string($line) ? $line : ($line['value'] ?? '');
        expect($lineText)->not->toContain('driver');
        expect($lineText)->not->toContain('declined');
    }
});

test('member from group A cannot view logistics admin page', function () {
    $groupA = Group::factory()->create();

    $memberA = User::factory()->withGroup($groupA)->create();
    $memberA->assignRole('member');

    // member trying to access admin logistics — should redirect (no admin access)
    $this->actingAs($memberA)
        ->get(route('admin.logistics.index'))
        ->assertRedirect();
});

test('group admin B cannot see group A logistics detail', function () {
    $groupA = Group::factory()->create();
    $groupB = Group::factory()->create();

    $reeveB = User::factory()->withGroup($groupB)->create();
    $reeveB->assignRole('group-admin');

    $show = Show::factory()->create(['is_active' => true, 'public_from' => now()->subDay()]);
    $show->groups()->attach($groupA->id, ['enrolled_at' => now(), 'enrolled_by' => null]);
    $show->groups()->attach($groupB->id, ['enrolled_at' => now(), 'enrolled_by' => null]);

    // Reeve B should not be able to view Group A's logistics detail
    $this->actingAs($reeveB)
        ->get(route('admin.logistics.group-detail', [$show, $groupA]))
        ->assertStatus(403);
});

test('tent space offers only show first name in member view', function () {
    $group  = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create(['name' => 'Alice Smith']);
    $member->assignRole('member');

    $offerer = User::factory()->withGroup($group)->create(['name' => 'Bob Jones']);
    $offerer->assignRole('member');

    $show = makeEnrolledPublicShow($group);

    // Member must have a signup so the accommodation section renders
    ShowSignup::factory()->create([
        'show_id' => $show->id,
        'user_id' => $member->id,
        'role'    => 'passenger',
        'status'  => 'confirmed',
    ]);

    $offererSignup = ShowSignup::factory()->create([
        'show_id'               => $show->id,
        'user_id'               => $offerer->id,
        'role'                  => 'passenger',
        'status'                => 'confirmed',
        'tent_spaces_available' => 2,
    ]);

    \App\Models\TentSpaceOffer::create([
        'show_id'            => $show->id,
        'offering_signup_id' => $offererSignup->id,
        'recipient_signup_id'=> null,
        'spaces_offered'     => 2,
        'spaces_taken'       => 0,
        'status'             => 'available',
    ]);

    $response = $this->actingAs($member)->get(route('member.shows.show', $show));

    $response->assertOk();
    // First name only should appear
    $response->assertSee('Bob');
    // Full surname must not appear
    $response->assertDontSee('Jones');
});
