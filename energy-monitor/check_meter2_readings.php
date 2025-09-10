<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Recent readings for Meter 2 (device_id 16):\n";

$readings = \App\Models\Reading::where('device_id', 16)
    ->orderBy('ts', 'desc')
    ->limit(10)
    ->get();

if ($readings->count() > 0) {
    foreach ($readings as $reading) {
        $rawData = is_array($reading->raw) ? json_encode($reading->raw) : $reading->raw;
        echo "ID: {$reading->id}, TS: {$reading->ts}, Power: {$reading->power_kw}, Energy: {$reading->energy_kwh}, Raw: {$rawData}\n";
    }
} else {
    echo "No readings found for Meter 2\n";
}

echo "\nTotal readings for device_id 16: " . \App\Models\Reading::where('device_id', 16)->count() . "\n";