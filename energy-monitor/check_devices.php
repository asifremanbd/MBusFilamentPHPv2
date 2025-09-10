<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Devices in database:\n";
foreach(App\Models\Device::all(['id', 'name']) as $device) {
    echo "ID: {$device->id}, Name: {$device->name}\n";
}

echo "\nRegisters in database:\n";
foreach(App\Models\Register::with('device')->get(['id', 'device_id', 'parameter_name', 'register_address']) as $register) {
    echo "Register ID: {$register->id}, Device: {$register->device->name} (ID: {$register->device_id}), Parameter: {$register->parameter_name}, Address: {$register->register_address}\n";
}