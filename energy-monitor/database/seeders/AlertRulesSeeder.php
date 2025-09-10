<?php

namespace Database\Seeders;

use App\Models\AlertRule;
use App\Models\Site;
use Illuminate\Database\Seeder;

class AlertRulesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sites = Site::all();

        foreach ($sites as $site) {
            // Out-of-hours Power Usage Alert
            AlertRule::create([
                'site_id' => $site->id,
                'name' => 'Out-of-hours Power Usage',
                'type' => 'power_usage',
                'conditions' => [
                    'threshold' => 5.0, // kW
                    'time_range' => [
                        'start' => '18:00',
                        'end' => '06:00'
                    ],
                    'weekends' => true,
                    'holidays' => true
                ],
                'is_active' => true,
            ]);

            // Device Offline Alert
            AlertRule::create([
                'site_id' => $site->id,
                'name' => 'Device Offline',
                'type' => 'device_offline',
                'conditions' => [
                    'timeout_minutes' => 60, // No data for 60 minutes
                    'check_interval' => 30 // Check every 30 minutes
                ],
                'is_active' => true,
            ]);

            // High Power Consumption Alert
            AlertRule::create([
                'site_id' => $site->id,
                'name' => 'High Power Consumption',
                'type' => 'threshold',
                'conditions' => [
                    'field' => 'power_kw',
                    'operator' => '>',
                    'value' => 50.0, // kW
                    'duration_minutes' => 15 // Sustained for 15 minutes
                ],
                'is_active' => true,
            ]);
        }
    }
}