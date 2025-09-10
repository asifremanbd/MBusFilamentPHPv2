<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Reading;

echo "Total readings: " . Reading::count() . "\n";
echo "\nReadings created today:\n";

$todayReadings = Reading::whereDate('created_at', today())
    ->orderBy('created_at', 'desc')
    ->get(['id', 'device_id', 'voltage', 'current', 'power_kw', 'energy_kwh', 'ts', 'created_at']);

if ($todayReadings->count() > 0) {
    foreach ($todayReadings as $reading) {
        echo "ID: {$reading->id}, Device: {$reading->device_id}, ";
        echo "V: {$reading->voltage}, A: {$reading->current}, ";
        echo "kW: {$reading->power_kw}, kWh: {$reading->energy_kwh}, ";
        echo "TS: {$reading->ts}, Created: {$reading->created_at}\n";
    }
} else {
    echo "No readings found for today.\n";
}

echo "\nLatest 5 readings (any date):\n";
$latestReadings = Reading::orderBy('created_at', 'desc')
    ->limit(5)
    ->get(['id', 'device_id', 'voltage', 'current', 'power_kw', 'energy_kwh', 'ts', 'created_at']);

foreach ($latestReadings as $reading) {
    echo "ID: {$reading->id}, Device: {$reading->device_id}, ";
    echo "V: {$reading->voltage}, A: {$reading->current}, ";
    echo "kW: {$reading->power_kw}, kWh: {$reading->energy_kwh}, ";
    echo "TS: {$reading->ts}, Created: {$reading->created_at}\n";
}