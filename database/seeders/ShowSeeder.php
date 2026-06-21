<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\Show;
use Illuminate\Database\Seeder;

class ShowSeeder extends Seeder
{
    public function run(): void
    {
        $stoke = Group::where('slug', 'stoke')->first();
        $derby = Group::where('slug', 'derby')->first();
        $birmingham = Group::where('slug', 'birmingham')->first();

        // Show 1 — Stafford Castle Assault
        $show1 = Show::create([
            'name'             => 'Stafford Castle Assault',
            'slug'             => 'stafford-castle-assault',
            'location_name'    => 'Stafford Castle',
            'location_address' => 'Castle Bank, Stafford, ST16 1DJ',
            'start_date'       => now()->addMonths(3)->toDateString(),
            'end_date'         => now()->addMonths(3)->toDateString(),
            'public_from'      => now()->addMonth(),
            'auto_enrol_groups' => false,
            'is_active'        => true,
        ]);

        $show1->groups()->attach(array_filter([
            $stoke?->id      => ['enrolled_at' => null, 'enrolled_by' => null],
            $derby?->id      => ['enrolled_at' => null, 'enrolled_by' => null],
        ]));

        // Show 2 — Battle of Bosworth Re-enactment (auto-enrol all three groups)
        $show2 = Show::create([
            'name'             => 'Battle of Bosworth Re-enactment',
            'slug'             => 'battle-of-bosworth-re-enactment',
            'location_name'    => 'Bosworth Battlefield',
            'location_address' => 'Ambion Lane, Sutton Cheney, Nuneaton CV13 0AD',
            'start_date'       => now()->addMonths(5)->toDateString(),
            'end_date'         => now()->addMonths(5)->addDay()->toDateString(),
            'public_from'      => now()->addWeeks(2),
            'auto_enrol_groups' => true,
            'is_active'        => true,
        ]);

        $enrolledAt = now();
        $show2->groups()->attach(array_filter([
            $stoke?->id      => ['enrolled_at' => $enrolledAt, 'enrolled_by' => null],
            $derby?->id      => ['enrolled_at' => $enrolledAt, 'enrolled_by' => null],
            $birmingham?->id => ['enrolled_at' => $enrolledAt, 'enrolled_by' => null],
        ]));

        // Show 3 — Winter Training Day
        $show3 = Show::create([
            'name'             => 'Winter Training Day',
            'slug'             => 'winter-training-day',
            'location_name'    => 'Derby City Centre',
            'location_address' => 'Derby City Centre, Derby, DE1 2SL',
            'start_date'       => now()->addWeeks(6)->toDateString(),
            'end_date'         => now()->addWeeks(6)->toDateString(),
            'public_from'      => now()->subDay(),
            'auto_enrol_groups' => false,
            'is_active'        => true,
        ]);

        // Pre-enrol Derby and Birmingham for testing (simulates Reeve having enrolled their groups)
        $enrolledAt3 = now();
        $show3->groups()->attach(array_filter([
            $derby?->id      => ['enrolled_at' => $enrolledAt3, 'enrolled_by' => null],
            $birmingham?->id => ['enrolled_at' => $enrolledAt3, 'enrolled_by' => null],
        ]));
    }
}
