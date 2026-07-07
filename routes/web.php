<?php

use App\Http\Controllers\Member\AccountController;
use App\Http\Controllers\Member\DriverPickupController;
use App\Http\Controllers\Member\MemberDashboardController;
use App\Http\Controllers\Member\PickupLocationController;
use App\Http\Controllers\Member\ShowListingController;
use App\Http\Controllers\Member\ShowSignupController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/privacy', [PrivacyController::class, 'show'])->name('privacy');

// Member-facing routes (authenticated, non-admin only)
Route::middleware(['auth', 'member'])->group(function () {
    Route::get('/dashboard', [MemberDashboardController::class, 'index'])->name('dashboard');

    Route::get('/shows', [ShowListingController::class, 'index'])->name('member.shows.index');
    Route::get('/shows/{show}', [ShowListingController::class, 'show'])->name('member.shows.show');

    Route::get('/shows/{show}/signup', [ShowSignupController::class, 'create'])->name('member.shows.signup.create');
    Route::post('/shows/{show}/signup', [ShowSignupController::class, 'store'])->name('member.shows.signup.store');
    Route::delete('/shows/{show}/signup', [ShowSignupController::class, 'destroy'])->name('member.shows.signup.destroy');
    Route::get('/shows/{show}/signup/edit', [ShowSignupController::class, 'edit'])->name('member.shows.signup.edit');
    Route::put('/shows/{show}/signup/edit', [ShowSignupController::class, 'update'])->name('member.shows.signup.update');

    Route::get('/account', [AccountController::class, 'show'])->name('member.account.show');
    Route::put('/account', [AccountController::class, 'update'])->name('member.account.update');
    Route::get('/account/export', [AccountController::class, 'export'])->name('member.account.export');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('member.account.destroy');

    Route::post('/account/blocked-passengers/{user}', [AccountController::class, 'blockPassenger'])->name('member.account.blocked-passengers.store');
    Route::delete('/account/blocked-passengers/{user}', [AccountController::class, 'unblockPassenger'])->name('member.account.blocked-passengers.destroy');

    Route::post('/account/pickup-locations', [PickupLocationController::class, 'store'])->name('member.pickup-locations.store');
    Route::put('/account/pickup-locations/{location}/default', [PickupLocationController::class, 'setDefault'])->name('member.pickup-locations.setDefault');
    Route::delete('/account/pickup-locations/{location}', [PickupLocationController::class, 'destroy'])->name('member.pickup-locations.destroy');

    Route::get('/shows/{show}/pickups', [DriverPickupController::class, 'index'])->name('member.shows.pickups.index');
    Route::post('/shows/{show}/pickups/{assignment}/confirm', [DriverPickupController::class, 'confirm'])->name('member.shows.pickups.confirm');
    Route::post('/shows/{show}/pickups/{assignment}/decline', [DriverPickupController::class, 'decline'])->name('member.shows.pickups.decline');
});

// Breeze profile routes (kept for compatibility, auth only)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Force password change for provisioned accounts
Route::middleware('auth')->group(function () {
    Route::get('/password/change', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'update'])->name('password.change.update');
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';

require __DIR__.'/debug.php';
