<?php

use App\Models\Group;
use App\Models\Show;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
});

test('unauthenticated users are redirected to login for member routes', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/shows')->assertRedirect('/login');
    $this->get('/account')->assertRedirect('/login');
});

test('unauthenticated users are redirected to login for admin routes', function () {
    $this->get('/admin')->assertRedirect('/login');
    $this->get('/admin/users')->assertRedirect('/login');
});

test('members cannot access admin panel', function () {
    $group = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');

    $this->actingAs($member)
        ->get('/admin')
        ->assertRedirect('/');
});

test('admins are redirected from member routes to admin panel', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertRedirect(route('admin.dashboard'));
});

test('group admin can access admin panel but not super admin sections', function () {
    $group = Group::factory()->create();
    $reeve = User::factory()->withGroup($group)->create();
    $reeve->assignRole('group-admin');

    // Can access admin panel
    $this->actingAs($reeve)
        ->get('/admin')
        ->assertOk();

    // Cannot access roles (requires assign roles permission)
    $this->actingAs($reeve)
        ->get('/admin/roles')
        ->assertStatus(403);
});

test('member from group A cannot access group B show signups', function () {
    $groupA = Group::factory()->create();
    $groupB = Group::factory()->create();

    $memberA = User::factory()->withGroup($groupA)->create();
    $memberA->assignRole('member');

    $reeve = User::factory()->withGroup($groupB)->create();
    $reeve->assignRole('group-admin');

    $show = Show::factory()->create([
        'public_from' => now()->subDay(),
        'is_active'   => true,
    ]);
    $show->groups()->attach($groupA->id, ['enrolled_at' => now(), 'enrolled_by' => null]);
    $show->groups()->attach($groupB->id, ['enrolled_at' => now(), 'enrolled_by' => null]);

    // Member A can view the show
    $this->actingAs($memberA)
        ->get(route('member.shows.show', $show))
        ->assertOk();

    // Reeve B in admin logistics for groupA → 403
    $this->actingAs($reeve)
        ->get(route('admin.logistics.group-detail', [$show, $groupA]))
        ->assertStatus(403);
});
