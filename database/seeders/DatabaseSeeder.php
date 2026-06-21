<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            GroupSeeder::class,
            SuperAdminSeeder::class,
            UserSeeder::class,
            ShowSeeder::class,
            SignupSeeder::class,
            SettingsSeeder::class,
        ]);
    }
}
