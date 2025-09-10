<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Reading;

echo "Total readings: " . Reading::count() . "\n";

if (Reading::count() > 0) {
    echo "\nLatest 3 readings:\n";
    $readings = Reading::latest()->take(3)->get();
    
    foreach ($readings as $reading) {
        echo "ID: {$reading->id}, Device: {$reading->device_id}, ";
        echo "Voltage: {$reading->voltage}, Current: {$reading->current}, ";
        echo "Power: {$reading->power_kw}, Energy: {$reading->energy_kwh}, ";
        echo "Timestamp: {$reading->ts}\n";
    }
}