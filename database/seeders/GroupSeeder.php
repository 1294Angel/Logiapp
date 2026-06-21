<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class GroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            ['name' => 'Stoke', 'slug' => 'stoke'],
            ['name' => 'Derby', 'slug' => 'derby'],
            ['name' => 'Birmingham', 'slug' => 'birmingham'],
        ];

        foreach ($groups as $data) {
            Group::firstOrCreate(['slug' => $data['slug']], array_merge($data, ['is_active' => true]));
        }
    }
}
