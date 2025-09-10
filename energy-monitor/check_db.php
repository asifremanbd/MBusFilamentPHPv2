<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== GATEWAYS ===\n";
$gateways = App\Models\Gateway::all();
foreach ($gateways as $gateway) {
    echo "{$gateway->id}: {$gateway->name} ({$gateway->ip_host}:{$gateway->port}) - {$gateway->status}\n";
}

echo "\n=== DEVICES ===\n";
$devices = App\Models\Device::with('gateway')->get();
foreach ($devices as $device) {
    $gatewayName = $device->gateway ? $device->gateway->name : 'None';
    echo "{$device->id}: {$device->name} (Unit {$device->server_id}) - Gateway: {$gatewayName}\n";
}

echo "\n=== RECENT READINGS ===\n";
$readings = App\Models\Reading::with('device')->latest('ts')->limit(5)->get();
foreach ($readings as $reading) {
    echo "{$reading->device->name}: {$reading->ts} - Energy: {$reading->energy_kwh} kWh, Power: {$reading->power_kw} kW\n";
}