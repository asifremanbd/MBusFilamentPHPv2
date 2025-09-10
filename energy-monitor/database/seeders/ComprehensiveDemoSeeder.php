<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Gateway;
use App\Models\Device;
use App\Models\Register;
use App\Models\Reading;
use App\Models\User;
use App\Models\Alert;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ComprehensiveDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->createDemoUser();
            $this->createGatewaysWithDevices();
            $this->generateHistoricalReadings();
            $this->createSampleAlerts();
        });
    }

    private function createDemoUser(): void
    {
        User::firstOrCreate([
            'email' => 'demo@energymonitor.com'
        ], [
            'name' => 'Demo Administrator',
            'password' => bcrypt('demo123'),
            'role' => 'admin',
        ]);
    }

    private function createGatewaysWithDevices(): void
    {
        $gatewayConfigs = [
            [
                'name' => 'Industrial Complex A - Main Building',
                'fixed_ip' => '192.168.100.10',
                'sim_number' => '+1234567890',
                'gsm_signal' => -68,
                'gnss_location' => '40.7128,-74.0060', // New York
                'gateway_type' => 'TRB140',
                'wan_ip' => '203.0.113.10',
                'sim_iccid' => '8901234567890123456',
                'sim_apn' => 'internet.provider.com',
                'sim_operator' => 'Verizon',
                'cpu_load' => 25.5,
                'memory_usage' => 45.2,
                'uptime_hours' => 720,
                'rssi' => -68,
                'rsrp' => -95,
                'rsrq' => -12,
                'sinr' => 15,
                'di1_status' => true,
                'di2_status' => false,
                'do1_status' => true,
                'do2_status' => false,
                'analog_input_voltage' => 12.5,
                'communication_status' => 'online',
                'devices' => [
                    ['name' => 'Main Energy Meter', 'slave_id' => 1, 'location_tag' => 'Electrical Room A'],
                    ['name' => 'HVAC Controller #1', 'slave_id' => 2, 'location_tag' => 'Roof Level'],
                    ['name' => 'Water Flow Meter', 'slave_id' => 3, 'location_tag' => 'Basement'],
                    ['name' => 'Emergency Generator', 'slave_id' => 4, 'location_tag' => 'Generator Room']
                ]
            ],
            [
                'name' => 'Manufacturing Plant B - Production Line',
                'fixed_ip' => '192.168.100.20',
                'sim_number' => '+1234567891',
                'gsm_signal' => -72,
                'gnss_location' => '34.0522,-118.2437', // Los Angeles
                'gateway_type' => 'TRB245',
                'wan_ip' => '203.0.113.20',
                'sim_iccid' => '8901234567890123457',
                'sim_apn' => 'internet.provider.com',
                'sim_operator' => 'AT&T',
                'cpu_load' => 35.8,
                'memory_usage' => 52.1,
                'uptime_hours' => 1440,
                'rssi' => -72,
                'rsrp' => -98,
                'rsrq' => -14,
                'sinr' => 12,
                'di1_status' => false,
                'di2_status' => true,
                'do1_status' => false,
                'do2_status' => true,
                'analog_input_voltage' => 11.8,
                'communication_status' => 'online',
                'devices' => [
                    ['name' => 'Production Line Motor #1', 'slave_id' => 1, 'location_tag' => 'Line A'],
                    ['name' => 'Compressor Unit', 'slave_id' => 2, 'location_tag' => 'Utility Room'],
                    ['name' => 'Temperature Controller', 'slave_id' => 3, 'location_tag' => 'Process Area'],
                    ['name' => 'Conveyor Belt System', 'slave_id' => 4, 'location_tag' => 'Line A'],
                    ['name' => 'Quality Control Station', 'slave_id' => 5, 'location_tag' => 'QC Area']
                ]
            ],
            [
                'name' => 'Office Building C - Smart Systems',
                'fixed_ip' => '192.168.100.30',
                'sim_number' => '+1234567892',
                'gsm_signal' => -65,
                'gnss_location' => '41.8781,-87.6298', // Chicago
                'gateway_type' => 'TRB140',
                'wan_ip' => '203.0.113.30',
                'sim_iccid' => '8901234567890123458',
                'sim_apn' => 'internet.provider.com',
                'sim_operator' => 'T-Mobile',
                'cpu_load' => 18.3,
                'memory_usage' => 38.7,
                'uptime_hours' => 2160,
                'rssi' => -65,
                'rsrp' => -92,
                'rsrq' => -10,
                'sinr' => 18,
                'di1_status' => true,
                'di2_status' => true,
                'do1_status' => false,
                'do2_status' => false,
                'analog_input_voltage' => 13.2,
                'communication_status' => 'online',
                'devices' => [
                    ['name' => 'Building Energy Monitor', 'slave_id' => 1, 'location_tag' => 'Main Panel'],
                    ['name' => 'Lighting Control System', 'slave_id' => 2, 'location_tag' => 'Floor 1-5'],
                    ['name' => 'Security System Controller', 'slave_id' => 3, 'location_tag' => 'Security Room']
                ]
            ],
            [
                'name' => 'Warehouse D - Storage Facility',
                'fixed_ip' => '192.168.100.40',
                'sim_number' => '+1234567893',
                'gsm_signal' => -78,
                'gnss_location' => '29.7604,-95.3698', // Houston
                'gateway_type' => 'TRB245',
                'wan_ip' => '203.0.113.40',
                'sim_iccid' => '8901234567890123459',
                'sim_apn' => 'internet.provider.com',
                'sim_operator' => 'Verizon',
                'cpu_load' => 42.1,
                'memory_usage' => 61.5,
                'uptime_hours' => 504,
                'rssi' => -78,
                'rsrp' => -102,
                'rsrq' => -16,
                'sinr' => 8,
                'di1_status' => false,
                'di2_status' => false,
                'do1_status' => true,
                'do2_status' => true,
                'analog_input_voltage' => 10.9,
                'communication_status' => 'warning',
                'devices' => [
                    ['name' => 'Refrigeration Unit #1', 'slave_id' => 1, 'location_tag' => 'Cold Storage A'],
                    ['name' => 'Refrigeration Unit #2', 'slave_id' => 2, 'location_tag' => 'Cold Storage B'],
                    ['name' => 'Loading Dock Controller', 'slave_id' => 3, 'location_tag' => 'Dock Area'],
                    ['name' => 'Inventory Scanner System', 'slave_id' => 4, 'location_tag' => 'Warehouse Floor']
                ]
            ],
            [
                'name' => 'Data Center E - Server Farm',
                'fixed_ip' => '192.168.100.50',
                'sim_number' => '+1234567894',
                'gsm_signal' => -70,
                'gnss_location' => '37.7749,-122.4194', // San Francisco
                'gateway_type' => 'TRB140',
                'wan_ip' => '203.0.113.50',
                'sim_iccid' => '8901234567890123460',
                'sim_apn' => 'internet.provider.com',
                'sim_operator' => 'AT&T',
                'cpu_load' => 55.7,
                'memory_usage' => 78.3,
                'uptime_hours' => 8760,
                'rssi' => -70,
                'rsrp' => -96,
                'rsrq' => -13,
                'sinr' => 14,
                'di1_status' => true,
                'di2_status' => false,
                'do1_status' => true,
                'do2_status' => true,
                'analog_input_voltage' => 12.1,
                'communication_status' => 'online',
                'devices' => [
                    ['name' => 'UPS System #1', 'slave_id' => 1, 'location_tag' => 'Power Room A'],
                    ['name' => 'UPS System #2', 'slave_id' => 2, 'location_tag' => 'Power Room B'],
                    ['name' => 'Cooling System Controller', 'slave_id' => 3, 'location_tag' => 'HVAC Room'],
                    ['name' => 'Environmental Monitor', 'slave_id' => 4, 'location_tag' => 'Server Room'],
                    ['name' => 'Fire Suppression System', 'slave_id' => 5, 'location_tag' => 'Safety Systems']
                ]
            ],
            [
                'name' => 'Remote Site F - Solar Farm',
                'fixed_ip' => '192.168.100.60',
                'sim_number' => '+1234567895',
                'gsm_signal' => -85,
                'gnss_location' => '33.4484,-112.0740', // Phoenix
                'gateway_type' => 'TRB245',
                'wan_ip' => '203.0.113.60',
                'sim_iccid' => '8901234567890123461',
                'sim_apn' => 'internet.provider.com',
                'sim_operator' => 'T-Mobile',
                'cpu_load' => 28.9,
                'memory_usage' => 41.2,
                'uptime_hours' => 4320,
                'rssi' => -85,
                'rsrp' => -108,
                'rsrq' => -18,
                'sinr' => 5,
                'di1_status' => true,
                'di2_status' => true,
                'do1_status' => false,
                'do2_status' => true,
                'analog_input_voltage' => 14.1,
                'communication_status' => 'offline',
                'devices' => [
                    ['name' => 'Solar Inverter #1', 'slave_id' => 1, 'location_tag' => 'Array Section A'],
                    ['name' => 'Solar Inverter #2', 'slave_id' => 2, 'location_tag' => 'Array Section B'],
                    ['name' => 'Weather Station', 'slave_id' => 3, 'location_tag' => 'Monitoring Tower']
                ]
            ]
        ];

        foreach ($gatewayConfigs as $config) {
            $devices = $config['devices'];
            unset($config['devices']);
            
            $gateway = Gateway::create($config);
            
            foreach ($devices as $deviceConfig) {
                $deviceConfig['gateway_id'] = $gateway->id;
                $device = Device::create($deviceConfig);
                $this->createRegistersForDevice($device, $gateway->name);
            }
        }
    }

    private function createRegistersForDevice(Device $device, string $gatewayName): void
    {
        $registerConfigs = $this->getRegisterConfigsForDevice($device->name, $device->id);
        
        foreach ($registerConfigs as $config) {
            Register::create($config);
        }
    }

    private function getRegisterConfigsForDevice(string $deviceName, int $deviceId): array
    {
        $configs = [
            'Main Energy Meter' => [
                ['parameter_name' => 'Voltage L1-N', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '220-240', 'critical' => true],
                ['parameter_name' => 'Voltage L2-N', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '220-240', 'critical' => true],
                ['parameter_name' => 'Voltage L3-N', 'register_address' => 40003, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '220-240', 'critical' => true],
                ['parameter_name' => 'Current L1', 'register_address' => 40004, 'data_type' => 'float', 'unit' => 'A', 'scale' => 0.001, 'normal_range' => '0-100', 'critical' => false],
                ['parameter_name' => 'Active Power Total', 'register_address' => 40005, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-50', 'critical' => true],
                ['parameter_name' => 'Energy Total', 'register_address' => 40006, 'data_type' => 'float', 'unit' => 'kWh', 'scale' => 0.1, 'normal_range' => '0-999999', 'critical' => false]
            ],
            'Building Energy Monitor' => [
                ['parameter_name' => 'Total Power Consumption', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-200', 'critical' => true],
                ['parameter_name' => 'Power Factor', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '', 'scale' => 0.01, 'normal_range' => '0.8-1.0', 'critical' => false],
                ['parameter_name' => 'Frequency', 'register_address' => 40003, 'data_type' => 'float', 'unit' => 'Hz', 'scale' => 0.01, 'normal_range' => '49.5-50.5', 'critical' => true]
            ],
            'HVAC Controller #1' => [
                ['parameter_name' => 'Supply Air Temperature', 'register_address' => 40001, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '18-25', 'critical' => false],
                ['parameter_name' => 'Return Air Temperature', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '20-28', 'critical' => false],
                ['parameter_name' => 'Fan Speed', 'register_address' => 40003, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '0-100', 'critical' => false],
                ['parameter_name' => 'Power Consumption', 'register_address' => 40004, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-15', 'critical' => false]
            ],
            'Water Flow Meter' => [
                ['parameter_name' => 'Flow Rate', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'L/min', 'scale' => 0.1, 'normal_range' => '0-500', 'critical' => false],
                ['parameter_name' => 'Total Volume', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'L', 'scale' => 1.0, 'normal_range' => '0-999999', 'critical' => false],
                ['parameter_name' => 'Pressure', 'register_address' => 40003, 'data_type' => 'float', 'unit' => 'bar', 'scale' => 0.01, 'normal_range' => '2-6', 'critical' => true]
            ],
            'Emergency Generator' => [
                ['parameter_name' => 'Engine RPM', 'register_address' => 40001, 'data_type' => 'int', 'unit' => 'RPM', 'scale' => 1.0, 'normal_range' => '1500-1800', 'critical' => true],
                ['parameter_name' => 'Oil Pressure', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'bar', 'scale' => 0.01, 'normal_range' => '3-7', 'critical' => true],
                ['parameter_name' => 'Coolant Temperature', 'register_address' => 40003, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '70-95', 'critical' => true],
                ['parameter_name' => 'Fuel Level', 'register_address' => 40004, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '20-100', 'critical' => false]
            ],
            'Production Line Motor #1' => [
                ['parameter_name' => 'Motor Speed', 'register_address' => 40001, 'data_type' => 'int', 'unit' => 'RPM', 'scale' => 1.0, 'normal_range' => '0-3000', 'critical' => false],
                ['parameter_name' => 'Motor Current', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'A', 'scale' => 0.01, 'normal_range' => '0-50', 'critical' => true],
                ['parameter_name' => 'Motor Temperature', 'register_address' => 40003, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '40-80', 'critical' => true],
                ['parameter_name' => 'Vibration Level', 'register_address' => 40004, 'data_type' => 'float', 'unit' => 'mm/s', 'scale' => 0.01, 'normal_range' => '0-10', 'critical' => false]
            ],
            'Compressor Unit' => [
                ['parameter_name' => 'Discharge Pressure', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'bar', 'scale' => 0.01, 'normal_range' => '8-12', 'critical' => true],
                ['parameter_name' => 'Suction Pressure', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'bar', 'scale' => 0.01, 'normal_range' => '2-4', 'critical' => true],
                ['parameter_name' => 'Oil Temperature', 'register_address' => 40003, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '60-90', 'critical' => false]
            ],
            'Temperature Controller' => [
                ['parameter_name' => 'Process Temperature', 'register_address' => 40001, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '150-200', 'critical' => true],
                ['parameter_name' => 'Setpoint Temperature', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '150-200', 'critical' => false],
                ['parameter_name' => 'Heater Output', 'register_address' => 40003, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '0-100', 'critical' => false]
            ],
            'Conveyor Belt System' => [
                ['parameter_name' => 'Belt Speed', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'm/min', 'scale' => 0.1, 'normal_range' => '0-50', 'critical' => false],
                ['parameter_name' => 'Motor Load', 'register_address' => 40002, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '0-85', 'critical' => false],
                ['parameter_name' => 'Belt Tension', 'register_address' => 40003, 'data_type' => 'float', 'unit' => 'N', 'scale' => 1.0, 'normal_range' => '500-1500', 'critical' => true]
            ],
            'Quality Control Station' => [
                ['parameter_name' => 'Inspection Count', 'register_address' => 40001, 'data_type' => 'int', 'unit' => 'pcs', 'scale' => 1.0, 'normal_range' => '0-1000', 'critical' => false],
                ['parameter_name' => 'Reject Count', 'register_address' => 40002, 'data_type' => 'int', 'unit' => 'pcs', 'scale' => 1.0, 'normal_range' => '0-50', 'critical' => false],
                ['parameter_name' => 'Quality Score', 'register_address' => 40003, 'data_type' => 'float', 'unit' => '%', 'scale' => 0.1, 'normal_range' => '95-100', 'critical' => true]
            ],
            'Lighting Control System' => [
                ['parameter_name' => 'Total Power Consumption', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-25', 'critical' => false],
                ['parameter_name' => 'Active Zones', 'register_address' => 40002, 'data_type' => 'int', 'unit' => 'zones', 'scale' => 1.0, 'normal_range' => '0-50', 'critical' => false],
                ['parameter_name' => 'Dimmer Level Average', 'register_address' => 40003, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '0-100', 'critical' => false]
            ],
            'Security System Controller' => [
                ['parameter_name' => 'Active Sensors', 'register_address' => 40001, 'data_type' => 'int', 'unit' => 'sensors', 'scale' => 1.0, 'normal_range' => '0-100', 'critical' => false],
                ['parameter_name' => 'System Status', 'register_address' => 40002, 'data_type' => 'int', 'unit' => 'status', 'scale' => 1.0, 'normal_range' => '1-3', 'critical' => true],
                ['parameter_name' => 'Battery Backup', 'register_address' => 40003, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '80-100', 'critical' => true]
            ],
            'Refrigeration Unit #1' => [
                ['parameter_name' => 'Evaporator Temperature', 'register_address' => 40001, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '-5-0', 'critical' => true],
                ['parameter_name' => 'Condenser Temperature', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '35-45', 'critical' => false],
                ['parameter_name' => 'Compressor Runtime', 'register_address' => 40003, 'data_type' => 'int', 'unit' => 'hours', 'scale' => 1.0, 'normal_range' => '0-8760', 'critical' => false],
                ['parameter_name' => 'Power Consumption', 'register_address' => 40004, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-8', 'critical' => false]
            ],
            'Refrigeration Unit #2' => [
                ['parameter_name' => 'Evaporator Temperature', 'register_address' => 40001, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '-5-0', 'critical' => true],
                ['parameter_name' => 'Condenser Temperature', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '35-45', 'critical' => false],
                ['parameter_name' => 'Compressor Runtime', 'register_address' => 40003, 'data_type' => 'int', 'unit' => 'hours', 'scale' => 1.0, 'normal_range' => '0-8760', 'critical' => false],
                ['parameter_name' => 'Power Consumption', 'register_address' => 40004, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-8', 'critical' => false]
            ],
            'Loading Dock Controller' => [
                ['parameter_name' => 'Door Position', 'register_address' => 40001, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '0-100', 'critical' => false],
                ['parameter_name' => 'Dock Leveler Position', 'register_address' => 40002, 'data_type' => 'int', 'unit' => 'mm', 'scale' => 1.0, 'normal_range' => '-100-100', 'critical' => false],
                ['parameter_name' => 'Safety Light Status', 'register_address' => 40003, 'data_type' => 'int', 'unit' => 'status', 'scale' => 1.0, 'normal_range' => '0-1', 'critical' => true]
            ],
            'Inventory Scanner System' => [
                ['parameter_name' => 'Scans Per Hour', 'register_address' => 40001, 'data_type' => 'int', 'unit' => 'scans/h', 'scale' => 1.0, 'normal_range' => '0-500', 'critical' => false],
                ['parameter_name' => 'Error Rate', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '%', 'scale' => 0.1, 'normal_range' => '0-5', 'critical' => false],
                ['parameter_name' => 'System Uptime', 'register_address' => 40003, 'data_type' => 'float', 'unit' => '%', 'scale' => 0.1, 'normal_range' => '95-100', 'critical' => true]
            ],
            'UPS System #1' => [
                ['parameter_name' => 'Input Voltage', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '220-240', 'critical' => true],
                ['parameter_name' => 'Output Voltage', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '220-240', 'critical' => true],
                ['parameter_name' => 'Battery Charge', 'register_address' => 40003, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '90-100', 'critical' => true],
                ['parameter_name' => 'Load Percentage', 'register_address' => 40004, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '0-80', 'critical' => false]
            ],
            'UPS System #2' => [
                ['parameter_name' => 'Input Voltage', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '220-240', 'critical' => true],
                ['parameter_name' => 'Output Voltage', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '220-240', 'critical' => true],
                ['parameter_name' => 'Battery Charge', 'register_address' => 40003, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '90-100', 'critical' => true],
                ['parameter_name' => 'Load Percentage', 'register_address' => 40004, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '0-80', 'critical' => false]
            ],
            'Cooling System Controller' => [
                ['parameter_name' => 'Chilled Water Supply Temp', 'register_address' => 40001, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '6-8', 'critical' => true],
                ['parameter_name' => 'Chilled Water Return Temp', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '12-14', 'critical' => false],
                ['parameter_name' => 'Chiller Power', 'register_address' => 40003, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-100', 'critical' => false],
                ['parameter_name' => 'Flow Rate', 'register_address' => 40004, 'data_type' => 'float', 'unit' => 'L/min', 'scale' => 1.0, 'normal_range' => '500-1500', 'critical' => true]
            ],
            'Environmental Monitor' => [
                ['parameter_name' => 'Server Room Temperature', 'register_address' => 40001, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '18-24', 'critical' => true],
                ['parameter_name' => 'Server Room Humidity', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '%RH', 'scale' => 0.1, 'normal_range' => '40-60', 'critical' => true],
                ['parameter_name' => 'Air Pressure', 'register_address' => 40003, 'data_type' => 'float', 'unit' => 'Pa', 'scale' => 1.0, 'normal_range' => '50-150', 'critical' => false]
            ],
            'Fire Suppression System' => [
                ['parameter_name' => 'System Pressure', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'bar', 'scale' => 0.01, 'normal_range' => '15-20', 'critical' => true],
                ['parameter_name' => 'Agent Level', 'register_address' => 40002, 'data_type' => 'int', 'unit' => '%', 'scale' => 1.0, 'normal_range' => '90-100', 'critical' => true],
                ['parameter_name' => 'System Status', 'register_address' => 40003, 'data_type' => 'int', 'unit' => 'status', 'scale' => 1.0, 'normal_range' => '1-1', 'critical' => true]
            ],
            'Solar Inverter #1' => [
                ['parameter_name' => 'DC Input Voltage', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '600-800', 'critical' => false],
                ['parameter_name' => 'AC Output Power', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-250', 'critical' => false],
                ['parameter_name' => 'Efficiency', 'register_address' => 40003, 'data_type' => 'float', 'unit' => '%', 'scale' => 0.1, 'normal_range' => '95-98', 'critical' => false],
                ['parameter_name' => 'Internal Temperature', 'register_address' => 40004, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '40-70', 'critical' => true]
            ],
            'Solar Inverter #2' => [
                ['parameter_name' => 'DC Input Voltage', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'V', 'scale' => 1.0, 'normal_range' => '600-800', 'critical' => false],
                ['parameter_name' => 'AC Output Power', 'register_address' => 40002, 'data_type' => 'float', 'unit' => 'kW', 'scale' => 0.001, 'normal_range' => '0-250', 'critical' => false],
                ['parameter_name' => 'Efficiency', 'register_address' => 40003, 'data_type' => 'float', 'unit' => '%', 'scale' => 0.1, 'normal_range' => '95-98', 'critical' => false],
                ['parameter_name' => 'Internal Temperature', 'register_address' => 40004, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '40-70', 'critical' => true]
            ],
            'Weather Station' => [
                ['parameter_name' => 'Solar Irradiance', 'register_address' => 40001, 'data_type' => 'float', 'unit' => 'W/m²', 'scale' => 1.0, 'normal_range' => '0-1200', 'critical' => false],
                ['parameter_name' => 'Ambient Temperature', 'register_address' => 40002, 'data_type' => 'float', 'unit' => '°C', 'scale' => 0.1, 'normal_range' => '-10-50', 'critical' => false],
                ['parameter_name' => 'Wind Speed', 'register_address' => 40003, 'data_type' => 'float', 'unit' => 'm/s', 'scale' => 0.1, 'normal_range' => '0-25', 'critical' => false],
                ['parameter_name' => 'Humidity', 'register_address' => 40004, 'data_type' => 'float', 'unit' => '%RH', 'scale' => 0.1, 'normal_range' => '0-100', 'critical' => false]
            ]
        ];

        $baseConfig = [
            'device_id' => $deviceId,
            'critical' => false,
            'notes' => 'Demo register for ' . $deviceName
        ];

        if (isset($configs[$deviceName])) {
            return array_map(function($config) use ($baseConfig) {
                return array_merge($baseConfig, $config);
            }, $configs[$deviceName]);
        }

        // Default registers for unknown devices
        return [
            array_merge($baseConfig, [
                'parameter_name' => 'Status',
                'register_address' => 40001,
                'data_type' => 'int',
                'unit' => 'status',
                'scale' => 1.0,
                'normal_range' => '0-1'
            ])
        ];
    }

    private function generateHistoricalReadings(): void
    {
        $registers = Register::with('device.gateway')->get();
        $now = Carbon::now();
        
        foreach ($registers as $register) {
            // Generate readings for the last 7 days, every 15 minutes
            for ($i = 0; $i < 672; $i++) { // 7 days * 24 hours * 4 readings per hour
                $timestamp = $now->copy()->subMinutes($i * 15);
                
                $value = $this->generateRealisticValue($register);
                
                Reading::create([
                    'device_id' => $register->device_id,
                    'register_id' => $register->id,
                    'value' => $value,
                    'timestamp' => $timestamp
                ]);
            }
        }
    }

    private function generateRealisticValue(Register $register): float
    {
        $ranges = [
            'Voltage' => [220, 240],
            'Current' => [0, 50],
            'Power' => [0, 100],
            'Temperature' => [20, 25],
            'Pressure' => [2, 6],
            'Speed' => [0, 1800],
            'Level' => [80, 100],
            'Flow' => [0, 100],
            'Efficiency' => [95, 98]
        ];

        // Determine range based on parameter name
        $range = [0, 100]; // default
        foreach ($ranges as $keyword => $keywordRange) {
            if (stripos($register->parameter_name, $keyword) !== false) {
                $range = $keywordRange;
                break;
            }
        }

        // Add some realistic variation
        $baseValue = rand($range[0] * 100, $range[1] * 100) / 100;
        $variation = ($range[1] - $range[0]) * 0.1; // 10% variation
        $noise = (rand(-100, 100) / 100) * $variation;
        
        return max(0, $baseValue + $noise);
    }

    private function createSampleAlerts(): void
    {
        $devices = Device::with('gateway')->get();
        
        // Create some sample alerts
        $alertConfigs = [
            [
                'device_id' => $devices->where('name', 'Emergency Generator')->first()?->id,
                'parameter_name' => 'Oil Pressure',
                'severity' => 'critical',
                'value' => 2.1,
                'message' => 'Oil pressure below critical threshold (2.5 bar)',
                'acknowledged' => false,
                'created_at' => Carbon::now()->subHours(2)
            ],
            [
                'device_id' => $devices->where('name', 'Refrigeration Unit #1')->first()?->id,
                'parameter_name' => 'Evaporator Temperature',
                'severity' => 'medium',
                'value' => 1.2,
                'message' => 'Evaporator temperature trending high (threshold: 0°C)',
                'acknowledged' => false,
                'created_at' => Carbon::now()->subMinutes(30)
            ],
            [
                'device_id' => $devices->where('name', 'UPS System #1')->first()?->id,
                'parameter_name' => 'Battery Charge',
                'severity' => 'medium',
                'value' => 92.0,
                'message' => 'UPS battery charge below 95%',
                'acknowledged' => true,
                'acknowledged_at' => Carbon::now()->subHours(4),
                'created_at' => Carbon::now()->subHours(6)
            ],
            [
                'device_id' => $devices->where('name', 'Main Energy Meter')->first()?->id,
                'parameter_name' => 'Active Power Total',
                'severity' => 'low',
                'value' => 42.5,
                'message' => 'Power consumption above normal operating range (40 kW)',
                'acknowledged' => false,
                'created_at' => Carbon::now()->subMinutes(15)
            ]
        ];

        foreach ($alertConfigs as $config) {
            if ($config['device_id']) {
                Alert::create($config);
            }
        }
    }
}