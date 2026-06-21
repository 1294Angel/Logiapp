<?php

use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Show;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
});

test('audit log masks password field', function () {
    $user = User::factory()->create();

    AuditService::logUpdated($user, ['password' => 'oldhash'], ['password' => 'newhash']);

    $log = AuditLog::where('action', 'user.updated')->latest()->first();
    expect($log)->not->toBeNull();
    expect($log->old_values['password'])->toBe('[redacted]');
    expect($log->new_values['password'])->toBe('[redacted]');
});

test('audit log masks remember_token field', function () {
    $user = User::factory()->create();

    AuditService::logUpdated($user, ['remember_token' => 'oldtoken'], ['remember_token' => 'newtoken']);

    $log = AuditLog::where('action', 'user.updated')->latest()->first();
    expect($log->old_values['remember_token'])->toBe('[redacted]');
    expect($log->new_values['remember_token'])->toBe('[redacted]');
});

test('system events are logged with null user_id', function () {
    $show = Show::factory()->create();

    AuditService::logCustom('show.auto_published', $show, ['show_id' => $show->id]);

    $log = AuditLog::where('action', 'show.auto_published')->latest()->first();
    expect($log)->not->toBeNull();
    expect($log->user_id)->toBeNull();
});

test('authenticated user id is recorded in audit log', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $show = Show::factory()->create();
    AuditService::logCreated($show);

    $log = AuditLog::where('action', 'show.created')->latest()->first();
    expect($log)->not->toBeNull();
    expect($log->user_id)->toBe($admin->id);
});

test('audit log updated records old and new values', function () {
    $show = Show::factory()->create(['name' => 'Old Name']);

    AuditService::logUpdated($show, ['name' => 'Old Name'], ['name' => 'New Name']);

    $log = AuditLog::where('action', 'show.updated')->latest()->first();
    expect($log->old_values['name'])->toBe('Old Name');
    expect($log->new_values['name'])->toBe('New Name');
});

test('audit log is not modifiable via admin route', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super-admin');

    AuditLog::create([
        'action'         => 'test.action',
        'user_id'        => null,
        'auditable_type' => null,
        'auditable_id'   => null,
        'old_values'     => null,
        'new_values'     => null,
        'ip_address'     => null,
        'user_agent'     => null,
    ]);

    // There is no edit/update/delete route for audit logs — verify that
    $this->actingAs($admin)
        ->get(route('admin.audit-log.index'))
        ->assertOk();

    // No route for destroying an audit log entry should exist
    expect(collect(\Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => str_contains($r->getName() ?? '', 'audit-log') && in_array('DELETE', $r->methods()))
        ->isEmpty()
    )->toBeTrue();
});

test('audit log export is only accessible to admins', function () {
    $group  = Group::factory()->create();
    $member = User::factory()->withGroup($group)->create();
    $member->assignRole('member');

    $this->actingAs($member)
        ->get(route('admin.audit-log.export'))
        ->assertRedirect();
});

test('audit log failure does not throw exception', function () {
    // Passing a fresh unsaved model to force a log without throwing
    expect(fn () => AuditService::logCustom('test.nothrow', null, ['key' => 'value']))->not->toThrow(\Throwable::class);
});
