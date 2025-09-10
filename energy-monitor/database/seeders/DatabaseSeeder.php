<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Check if we should run demo data seeding
        if (config('app.env') === 'demo' || env('SEED_DEMO_DATA', false)) {
            $this->call([
                ComprehensiveDemoSeeder::class,
            ]);
        }
    }
}
