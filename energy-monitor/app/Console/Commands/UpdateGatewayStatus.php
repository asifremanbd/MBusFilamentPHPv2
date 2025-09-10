<?php

namespace App\Console\Commands;

use App\Models\Gateway;
use App\Models\Reading;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateGatewayStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gateway:update-status {--gateway-id= : Update specific gateway by ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update gateway status based on device connectivity and recent readings';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting gateway status update...');

        // Get gateways to update
        $gateways = $this->option('gateway-id') 
            ? Gateway::where('id', $this->option('gateway-id'))->get()
            : Gateway::all();

        if ($gateways->isEmpty()) {
            $this->warn('No gateways found to update.');
            return self::SUCCESS;
        }

        $updatedCount = 0;
        $onlineCount = 0;
        $offlineCount = 0;

        foreach ($gateways as $gateway) {
            $oldStatus = $gateway->status;
            $newStatus = $this->determineGatewayStatus($gateway);

            if ($oldStatus !== $newStatus) {
                $gateway->update(['status' => $newStatus]);
                $updatedCount++;
                
                $this->line("Gateway '{$gateway->name}' status changed from '{$oldStatus}' to '{$newStatus}'");
                
                Log::info('Gateway status updated', [
                    'gateway_id' => $gateway->id,
                    'gateway_name' => $gateway->name,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'ip_host' => $gateway->ip_host,
                ]);
            }

            if ($newStatus === 'online') {
                $onlineCount++;
            } else {
                $offlineCount++;
            }
        }

        $this->info("Gateway status update completed:");
        $this->line("- Total gateways: {$gateways->count()}");
        $this->line("- Updated: {$updatedCount}");
        $this->line("- Online: {$onlineCount}");
        $this->line("- Offline: {$offlineCount}");

        return self::SUCCESS;
    }

    /**
     * Determine gateway status based on device connectivity
     */
    private function determineGatewayStatus(Gateway $gateway): string
    {
        // Get all devices for this gateway
        $devices = $gateway->devices;

        if ($devices->isEmpty()) {
            // No devices configured - gateway is offline
            return 'offline';
        }

        // Check for recent readings (last 30 minutes)
        $recentReadingsThreshold = now()->subMinutes(30);
        
        $devicesWithRecentReadings = $devices->filter(function ($device) use ($recentReadingsThreshold) {
            return $device->readings()
                ->where('ts', '>=', $recentReadingsThreshold)
                ->exists();
        });

        $totalDevices = $devices->count();
        $activeDevices = $devicesWithRecentReadings->count();
        $activePercentage = $totalDevices > 0 ? ($activeDevices / $totalDevices) * 100 : 0;

        // Determine status based on active device percentage
        if ($activePercentage >= 80) {
            // 80% or more devices are active - gateway is online
            return 'online';
        } elseif ($activePercentage >= 20) {
            // 20-79% devices are active - gateway has issues but partially working
            // For now, we'll consider this offline, but could be 'warning' status
            return 'offline';
        } else {
            // Less than 20% devices are active - gateway is offline
            return 'offline';
        }
    }

    /**
     * Check if gateway can be reached via Modbus
     * This is a placeholder for future Modbus connectivity testing
     */
    private function testModbusConnectivity(Gateway $gateway): bool
    {
        // TODO: Implement actual Modbus connectivity test
        // For now, we rely on device readings to determine connectivity
        
        // This could use the python-modbus-service to test connectivity
        // or implement a simple TCP socket test to the gateway IP:port
        
        return true; // Placeholder
    }
}