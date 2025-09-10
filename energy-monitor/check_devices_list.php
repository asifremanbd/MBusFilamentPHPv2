<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "All devices in database:\n";

$devices = \App\Models\Device::all(['id', 'name', 'gateway_id']);

foreach ($devices as $device) {
    echo "ID: {$device->id}, Name: {$device->name}, Gateway: {$device->gateway_id}\n";
}

echo "\nTotal devices: " . $devices->count() . "\n";