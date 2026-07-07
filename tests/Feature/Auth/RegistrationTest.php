<?php

use App\Models\Group;
use App\Models\User;

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
});

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $group = Group::factory()->create(['is_active' => true]);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'group_id' => $group->id,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email_hash', App\Support\BlindIndex::make('test@example.com'))->first();
    expect($user->group_id)->toBe($group->id);
    expect($user->hasRole('member'))->toBeTrue();
});

test('registration requires a valid active group', function () {
    $inactive = Group::factory()->create(['is_active' => false]);

    $response = $this->from('/register')->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'group_id' => $inactive->id,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors('group_id');
    $this->assertGuest();
});
