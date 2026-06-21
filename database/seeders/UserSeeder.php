<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\PickupLocation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $stoke = Group::where('slug', 'stoke')->firstOrFail();
        $derby = Group::where('slug', 'derby')->firstOrFail();

        // Admin (no group)
        $admin = User::firstOrCreate(
            ['email' => 'admin@localhost.test'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $admin->assignRole('admin');

        // Group Admin — Stoke
        $reeveStoke = User::firstOrCreate(
            ['email' => 'reeve.stoke@localhost.test'],
            [
                'name' => 'Reeve Stoke',
                'password' => Hash::make('password'),
                'group_id' => $stoke->id,
                'is_active' => true,
            ]
        );
        $reeveStoke->assignRole('group-admin');

        // Group Admin — Derby
        $reeveDerby = User::firstOrCreate(
            ['email' => 'reeve.derby@localhost.test'],
            [
                'name' => 'Reeve Derby',
                'password' => Hash::make('password'),
                'group_id' => $derby->id,
                'is_active' => true,
            ]
        );
        $reeveDerby->assignRole('group-admin');

        // 5 Stoke members (mix of drivers and passengers)
        $stokeMembers = collect();
        $stokeMembers->push(User::factory()->driver()->withGroup($stoke)->create());
        $stokeMembers->push(User::factory()->driver()->withGroup($stoke)->create());
        $stokeMembers->push(User::factory()->passenger()->withGroup($stoke)->create());
        $stokeMembers->push(User::factory()->passenger()->withGroup($stoke)->create());
        $stokeMembers->push(User::factory()->passenger()->withGroup($stoke)->create());

        foreach ($stokeMembers as $member) {
            $member->assignRole('member');
        }

        // Give Stoke drivers 1-3 pickup locations each
        $stokeMembers->where('willing_to_drive', true)->each(function (User $driver) {
            $count = rand(1, 3);
            PickupLocation::factory()->count($count)->create(['user_id' => $driver->id]);
            // Mark the first as default
            PickupLocation::where('user_id', $driver->id)->first()->update(['is_default' => true]);
        });

        // 5 Derby members (mix of drivers and passengers)
        $derbyMembers = collect();
        $derbyMembers->push(User::factory()->driver()->withGroup($derby)->create());
        $derbyMembers->push(User::factory()->driver()->withGroup($derby)->create());
        $derbyMembers->push(User::factory()->passenger()->withGroup($derby)->create());
        $derbyMembers->push(User::factory()->passenger()->withGroup($derby)->create());
        $derbyMembers->push(User::factory()->passenger()->withGroup($derby)->create());

        foreach ($derbyMembers as $member) {
            $member->assignRole('member');
        }

        // Give Derby drivers 1-3 pickup locations each
        $derbyMembers->where('willing_to_drive', true)->each(function (User $driver) {
            $count = rand(1, 3);
            PickupLocation::factory()->count($count)->create(['user_id' => $driver->id]);
            PickupLocation::where('user_id', $driver->id)->first()->update(['is_default' => true]);
        });
    }
}
