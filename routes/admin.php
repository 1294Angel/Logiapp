<?php

use App\Http\Controllers\Admin\AccountProvisioningController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\LogisticsController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShowController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('users', UserController::class);
    Route::resource('groups', GroupController::class);
    Route::post('groups/{id}/restore', [GroupController::class, 'restore'])->name('groups.restore');
    Route::resource('roles', RoleController::class);
    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    Route::get('audit-log/export', [AuditLogController::class, 'export'])->name('audit-log.export');

    Route::resource('shows', ShowController::class);
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('shows/{show}/groups', [ShowController::class, 'attachGroup'])->name('shows.groups.attach');
    Route::delete('shows/{show}/groups/{group}', [ShowController::class, 'detachGroup'])->name('shows.groups.detach');
    Route::post('shows/{show}/groups/{group}/enrol', [ShowController::class, 'enrolGroup'])->name('shows.groups.enrol');
    Route::post('shows/{show}/run-sort', [ShowController::class, 'runSort'])->name('shows.run-sort');

    Route::get('logistics', [LogisticsController::class, 'index'])->name('logistics.index');
    Route::get('logistics/{show}', [LogisticsController::class, 'show'])->name('logistics.show');
    Route::get('logistics/{show}/{group}', [LogisticsController::class, 'groupDetail'])->name('logistics.group-detail');
    Route::post('logistics/{show}/{group}/assign', [LogisticsController::class, 'assign'])->name('logistics.assign');
    Route::post('logistics/{show}/{group}/unassign', [LogisticsController::class, 'unassign'])->name('logistics.unassign');
    Route::post('logistics/{show}/{group}/run-sort', [LogisticsController::class, 'runSort'])->name('logistics.run-sort');

    // Super-admin only: regions and account provisioning
    Route::resource('regions', RegionController::class);
    Route::get('provisioning', [AccountProvisioningController::class, 'index'])->name('provisioning.index');
    Route::post('provisioning/generate-groups', [AccountProvisioningController::class, 'generateGroupAccounts'])->name('provisioning.generate-groups');
    Route::post('provisioning/generate-regions', [AccountProvisioningController::class, 'generateRegionAccounts'])->name('provisioning.generate-regions');
    Route::post('provisioning/reset-password/{user}', [AccountProvisioningController::class, 'resetPassword'])->name('provisioning.reset-password');

});
