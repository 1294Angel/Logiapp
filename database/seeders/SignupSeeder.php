<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;
use Illuminate\Database\Seeder;

class SignupSeeder extends Seeder
{
    public function run(): void
    {
        $derby = Group::where('slug', 'derby')->first();
        if (! $derby) {
            return;
        }

        // Winter Training Day is enrolled for Derby — create confirmed signups for testing sort
        $show = Show::where('slug', 'winter-training-day')->first();
        if (! $show) {
            return;
        }

        $drivers = User::where('group_id', $derby->id)
            ->where('willing_to_drive', true)
            ->where('is_active', true)
            ->get();

        $passengers = User::where('group_id', $derby->id)
            ->where('willing_to_drive', false)
            ->where('is_active', true)
            ->get();

        foreach ($drivers as $driver) {
            ShowSignup::firstOrCreate(
                ['show_id' => $show->id, 'user_id' => $driver->id],
                [
                    'role'   => 'driver',
                    'status' => 'confirmed',
                ]
            );
        }

        foreach ($passengers as $passenger) {
            ShowSignup::firstOrCreate(
                ['show_id' => $show->id, 'user_id' => $passenger->id],
                [
                    'role'                => 'passenger',
                    'status'              => 'confirmed',
                    'pickup_location_id'  => $passenger->pickupLocations()->where('is_default', true)->value('id'),
                ]
            );
        }
    }
}
