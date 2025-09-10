<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Reading;

echo "=== Debug Latest Reading ===\n";

$reading = Reading::latest('ts')->first();

if ($reading) {
    echo "Reading ID: {$reading->id}\n";
    echo "Device ID: {$reading->device_id}\n";
    echo "Timestamp: {$reading->ts}\n";
    echo "Raw data structure:\n";
    echo json_encode($reading->raw, JSON_PRETTY_PRINT) . "\n";
} else {
    echo "No readings found\n";
}