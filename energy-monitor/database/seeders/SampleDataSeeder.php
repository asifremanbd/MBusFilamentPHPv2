<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Reading;
use Carbon\Carbon;

class SampleDataSeeder extends Seeder
{
    public function run()
    {
        // Create sample readings for the last 24 hours
        for ($i = 0; $i < 24; $i++) {
            Reading::create([
                'device_id' => 1,
                'ts' => Carbon::now()->subHours($i),
                'voltage' => 220 + rand(-10, 10),
                'current' => 5 + rand(-1, 1),
                'power_kw' => 1.1 + (rand(-20, 20) / 100),
                'energy_kwh' => 10 + $i * 0.5,
                'pulse_count' => rand(1000, 2000),
                'raw' => json_encode(['temp' => 25 + rand(-5, 5)])
            ]);
        }
    }
}