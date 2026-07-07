<?php

use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
});

test('admin can create a show', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->post(route('admin.shows.store'), [
        'name'              => 'Test Show',
        'location_name'     => 'Test Venue',
        'location_address'  => '123 Test St, London',
        'start_date'        => now()->addMonths(2)->toDateString(),
        'end_date'          => now()->addMonths(2)->toDateString(),
        'public_from'       => now()->addMonth()->toDateString(),
        'is_active'         => true,
        'auto_enrol_groups' => false,
        'sort_days_before'  => 7,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('shows', ['name' => 'Test Show']);
});

test('auto enrol correctly sets enrolled_at on show_groups', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $group = Group::factory()->create();

    $this->actingAs($admin)->post(route('admin.shows.store'), [
        'name'              => 'Auto Enrol Show',
        'location_name'     => 'Venue',
        'location_address'  => 'Addr',
        'start_date'        => now()->addMonths(2)->toDateString(),
        'end_date'          => now()->addMonths(2)->toDateString(),
        'public_from'       => now()->addMonth()->toDateString(),
        'is_active'         => true,
        'auto_enrol_groups' => true,
        'applicable_groups' => [$group->id],
        'sort_days_before'  => 7,
    ]);

    $this->assertDatabaseHas('show_groups', [
        'group_id'    => $group->id,
    ]);

    $show = Show::where('name', 'Auto Enrol Show')->first();
    $this->assertNotNull($show->showGroups()->where('group_id', $group->id)->first()->enrolled_at);
});

test('show is not visible to members before public_from', function () {
    $group = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');

    $show = Show::factory()->create([
        'public_from' => now()->addDay(),
        'is_active'   => true,
    ]);
    $show->groups()->attach($group->id, ['enrolled_at' => now(), 'enrolled_by' => null]);

    $this->actingAs($member)
        ->get(route('member.shows.show', $show))
        ->assertStatus(404);
});

test('show is visible to members after public_from if group is enrolled', function () {
    $group = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');

    $show = Show::factory()->create([
        'public_from' => now()->subDay(),
        'is_active'   => true,
    ]);
    $show->groups()->attach($group->id, ['enrolled_at' => now(), 'enrolled_by' => null]);

    $this->actingAs($member)
        ->get(route('member.shows.show', $show))
        ->assertOk();
});

test('show is not visible to unenrolled group', function () {
    $groupA = Group::factory()->create();
    $groupB = Group::factory()->create();
    $member = User::factory()->withGroup($groupB)->create();
    $member->assignRole('member');

    $show = Show::factory()->create([
        'public_from' => now()->subDay(),
        'is_active'   => true,
    ]);
    $show->groups()->attach($groupA->id, ['enrolled_at' => now(), 'enrolled_by' => null]);

    $this->actingAs($member)
        ->get(route('member.shows.show', $show))
        ->assertStatus(404);
});

test('archiving a show with confirmed signups is blocked', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super-admin');

    $group = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');

    $show = Show::factory()->create(['is_active' => true]);
    ShowSignup::factory()->create([
        'show_id' => $show->id,
        'user_id' => $member->id,
        'role'    => 'passenger',
        'status'  => 'confirmed',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.shows.destroy', $show))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('shows', ['id' => $show->id]);
});
