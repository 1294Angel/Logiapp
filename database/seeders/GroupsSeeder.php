migrate:fresh --see<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class GroupsSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            ['name' => 'Stoke', 'slug' => 'stoke'],
            ['name' => 'Derby', 'slug' => 'derby'],
            ['name' => 'Birmingham', 'slug' => 'birmingham'],
        ];

        foreach ($groups as $group) {
            Group::firstOrCreate(['slug' => $group['slug']], $group);
        }
    }
}
