<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CheckGatewayConnectivity implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        \Log::info('Starting gateway connectivity check');
        
        $gateways = \App\Models\Gateway::all();
        $checkedCount = 0;
        $onlineCount = 0;
        
        foreach ($gateways as $gateway) {
            try {
                $wasOnline = $gateway->isOnline();
                $gateway->updateConnectivityStatus();
                $isOnline = $gateway->fresh()->isOnline();
                
                $checkedCount++;
                if ($isOnline) {
                    $onlineCount++;
                }
                
                // Log status changes
                if ($wasOnline !== $isOnline) {
                    \Log::info("Gateway {$gateway->name} status changed from " . 
                             ($wasOnline ? 'online' : 'offline') . " to " . 
                             ($isOnline ? 'online' : 'offline'));
                }
                
            } catch (\Exception $e) {
                \Log::error("Failed to check connectivity for gateway {$gateway->name}: " . $e->getMessage());
            }
        }
        
        \Log::info("Gateway connectivity check completed: {$onlineCount}/{$checkedCount} gateways online");
    }
}
