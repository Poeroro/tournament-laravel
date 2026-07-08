<?php

namespace Database\Seeders;

use App\Models\Participant;
use App\Models\Tournament;
use App\Services\BracketEngine;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $names = [
            'Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo', 'Foxtrot',
            'Golf', 'Hotel', 'India', 'Juliet', 'Kilo', 'Lima',
            'Mike', 'November', 'Oscar', 'Papa',
        ];

        $defs = [
            ['Spring Smash 2026', 'single_elimination', 'bo3', 8, null, null, null,
                'A fast single-elimination showdown for the spring season crown.'],
            ['Winter Circuit', 'double_elimination', 'bo3', 6, null, null, null,
                'Double-elimination grudge matches — lose twice and you are out.'],
            ['Community League', 'round_robin', 'bo1', 6, null, null, null,
                'Everyone plays everyone. Pure points decide the champ.'],
            ['Swift Swiss', 'swiss', 'bo1', 8, null, null, 5,
                'Five rounds of Swiss pairings. No early exits.'],
            ['Champions Cup', 'group_playoff', 'bo3', 8, 2, 2, null,
                'Two groups, top two advance to a knockout playoff.'],
        ];

        if (Tournament::count() === 0) {
        foreach ($defs as $i => [$name, $type, $format, $max, $gc, $apg, $swiss, $desc]) {
            $t = Tournament::create([
                'name' => $name,
                'description' => $desc,
                'type' => $type,
                'format' => $format,
                'status' => 'draft',
                'max_participants' => $max,
                'group_count' => $gc,
                'advancing_per_group' => $apg,
                'swiss_rounds' => $swiss,
                'venue' => ['Main Arena', 'Online', 'Community Hall', 'Twitch Stage', 'Grand Pavilion'][$i],
                'start_date' => now()->addDays($i * 3),
            ]);

            $count = min($max, count($names));
            for ($s = 1; $s <= $count; $s++) {
                Participant::create([
                    'tournament_id' => $t->id,
                    'name' => $names[$s - 1],
                    'seed' => $s,
                    'status' => 'approved',
                ]);
            }

            BracketEngine::build($t);
        }
        }

        \App\Models\Admin::updateOrCreate(
            ['username' => env('ADMIN_USERNAME', 'admin')],
            ['password' => \Illuminate\Support\Facades\Hash::make(env('ADMIN_PASSWORD', 'champion2026'))]
        );
    }
}
