<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Reading;

echo "=== Latest Teltonika Readings ===\n";

$readings = Reading::with('device')
    ->latest('ts')
    ->take(5)
    ->get();

foreach ($readings as $reading) {
    echo "Device: {$reading->device->name} (ID: {$reading->device_id})\n";
    echo "Time: {$reading->ts}\n";
    
    if ($reading->raw) {
        foreach ($reading->raw as $param => $data) {
            if (is_array($data) && isset($data['parameter'], $data['value'], $data['unit'])) {
                $value = $data['value'];
                $unit = $data['unit'];
                
                // Format specific parameters
                if (str_contains($data['parameter'], 'Uptime')) {
                    $hours = floor($value / 3600);
                    $minutes = floor(($value % 3600) / 60);
                    $seconds = $value % 60;
                    echo "  {$data['parameter']}: {$value}s ({$hours}h {$minutes}m {$seconds}s)\n";
                } elseif (str_contains($data['parameter'], 'Temperature')) {
                    echo "  {$data['parameter']}: {$value}°C\n";
                } elseif (str_contains($data['parameter'], 'Signal')) {
                    echo "  {$data['parameter']}: {$value} dBm\n";
                } else {
                    echo "  {$data['parameter']}: {$value} {$unit}\n";
                }
            }
        }
    }
    echo "---\n";
}