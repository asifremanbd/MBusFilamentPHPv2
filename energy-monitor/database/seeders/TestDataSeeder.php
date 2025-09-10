<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\Gateway;
use App\Models\Site;
use App\Models\User;
// UserDeviceAssignment removed for simplified version
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin users
        $admin1 = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '+1234567890',
                'email_notifications' => true,
                'sms_notifications' => false,
                'notification_critical_only' => false,
            ]
        );

        $admin2 = User::firstOrCreate(
            ['email' => 'admin-critical@example.com'],
            [
                'name' => 'Admin Critical Only',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '+1234567891',
                'email_notifications' => true,
                'sms_notifications' => false,
                'notification_critical_only' => true,
            ]
        );

        // Create operator users
        $operator1 = User::firstOrCreate(
            ['email' => 'operator1@example.com'],
            [
                'name' => 'Operator One',
                'password' => Hash::make('password'),
                'role' => 'operator',
                'phone' => '+1234567892',
                'email_notifications' => true,
                'sms_notifications' => false,
                'notification_critical_only' => false,
            ]
        );

        $operator2 = User::firstOrCreate(
            ['email' => 'operator2@example.com'],
            [
                'name' => 'Operator Two',
                'password' => Hash::make('password'),
                'role' => 'operator',
                'phone' => '+1234567893',
                'email_notifications' => false,
                'sms_notifications' => true,
                'notification_critical_only' => false,
            ]
        );

        // Create sites first
        $site1 = Site::firstOrCreate(
            ['name' => 'Main Site'],
            [
                'address' => 'Flintbek, Germany',
                'timezone' => 'Europe/Berlin',
            ]
        );

        $site2 = Site::firstOrCreate(
            ['name' => 'Test Site'],
            [
                'address' => 'Los Angeles, CA, USA',
                'timezone' => 'America/Los_Angeles',
            ]
        );

        // Create gateways with new schema
        $gateway1 = Gateway::firstOrCreate(
            ['name' => 'OEMIA Gateway 1'],
            [
                'site_id' => $site1->id,
                'ip_host' => '10.225.57.5',
                'port' => 502,
                'server_id' => 1,
                'status' => 'online',
            ]
        );

        $gateway2 = Gateway::firstOrCreate(
            ['name' => 'Test Gateway 2'],
            [
                'site_id' => $site2->id,
                'ip_host' => '192.168.1.101',
                'port' => 502,
                'server_id' => 2,
                'status' => 'offline',
            ]
        );

        // Create devices with new schema
        $device1 = Device::firstOrCreate(
            ['name' => 'Power Meter 1', 'gateway_id' => $gateway1->id],
            [
                'type' => 'energy_meter',
                'register_map' => [
                    'voltage' => ['address' => 40001, 'type' => 'float'],
                    'current' => ['address' => 40003, 'type' => 'float'],
                    'power' => ['address' => 40005, 'type' => 'float']
                ],
            ]
        );

        $device2 = Device::firstOrCreate(
            ['name' => 'Water Meter 1', 'gateway_id' => $gateway1->id],
            [
                'type' => 'pulse_counter',
                'register_map' => [
                    'flow_rate' => ['address' => 40001, 'type' => 'float'],
                    'total_volume' => ['address' => 40003, 'type' => 'float']
                ],
            ]
        );

        $device3 = Device::firstOrCreate(
            ['name' => 'AC Unit 1', 'gateway_id' => $gateway2->id],
            [
                'type' => 'sensor',
                'register_map' => [
                    'temperature' => ['address' => 40001, 'type' => 'float'],
                    'power_consumption' => ['address' => 40003, 'type' => 'float']
                ],
            ]
        );

        $device4 = Device::firstOrCreate(
            ['name' => 'Heater 1', 'gateway_id' => $gateway2->id],
            [
                'type' => 'other',
                'register_map' => [
                    'temperature' => ['address' => 40001, 'type' => 'float'],
                    'power_consumption' => ['address' => 40003, 'type' => 'float']
                ],
            ]
        );

        // Device assignments removed for simplified version
        // Alert creation removed - using new AlertEvent/AlertRule system instead
    }


}
