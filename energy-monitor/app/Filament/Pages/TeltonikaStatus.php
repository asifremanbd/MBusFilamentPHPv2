<?php

namespace App\Filament\Pages;

use App\Models\Reading;
use App\Models\Device;
use Filament\Pages\Page;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Contracts\View\View;

class TeltonikaStatus extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-signal';
    
    protected static string $view = 'filament.pages.teltonika-status';
    
    protected static ?string $navigationGroup = 'Monitoring';
    
    protected static ?int $navigationSort = 1;
    
    protected static ?string $title = 'Teltonika RUT Status';
    
    protected static ?string $navigationLabel = 'RUT Status';
    
    public function getViewData(): array
    {
        // Get the Teltonika device
        $teltonika = Device::where('name', 'RUT Device')->first();
        
        if (!$teltonika) {
            return [
                'device' => null,
                'status' => 'Device not found',
                'readings' => collect(),
            ];
        }
        
        // Get latest readings
        $latestReadings = Reading::where('device_id', $teltonika->id)
            ->latest('ts')
            ->take(20)
            ->get();
        
        // Parse readings into structured data
        $statusData = [
            'system_uptime' => null,
            'mobile_signal' => null,
            'temperature' => null,
            'digital_input' => null,
            'active_sim' => null,
            'last_update' => null,
            'uptime_formatted' => null,
            'signal_quality' => null,
            'temp_status' => null,
        ];
        
        foreach ($latestReadings as $reading) {
            if ($reading->raw) {
                foreach ($reading->raw as $param => $data) {
                    if (is_array($data) && isset($data['parameter'], $data['value'])) {
                        $parameter = $data['parameter'];
                        $value = $data['value'];
                        
                        if (str_contains($parameter, 'System Uptime') && $statusData['system_uptime'] === null) {
                            $statusData['system_uptime'] = $value;
                            $statusData['last_update'] = $reading->ts;
                            
                            // Format uptime
                            $hours = floor($value / 3600);
                            $minutes = floor(($value % 3600) / 60);
                            $seconds = $value % 60;
                            $statusData['uptime_formatted'] = "{$hours}h {$minutes}m {$seconds}s";
                            
                        } elseif (str_contains($parameter, 'Mobile Signal') && $statusData['mobile_signal'] === null) {
                            $statusData['mobile_signal'] = $value;
                            
                            // Determine signal quality
                            if ($value > -70) {
                                $statusData['signal_quality'] = 'Excellent';
                            } elseif ($value > -85) {
                                $statusData['signal_quality'] = 'Good';
                            } elseif ($value > -100) {
                                $statusData['signal_quality'] = 'Fair';
                            } else {
                                $statusData['signal_quality'] = 'Poor';
                            }
                            
                        } elseif (str_contains($parameter, 'Temperature') && $statusData['temperature'] === null) {
                            $statusData['temperature'] = $value;
                            
                            // Determine temperature status
                            if ($value < 50) {
                                $statusData['temp_status'] = 'Cool';
                            } elseif ($value < 65) {
                                $statusData['temp_status'] = 'Normal';
                            } elseif ($value < 75) {
                                $statusData['temp_status'] = 'Warm';
                            } else {
                                $statusData['temp_status'] = 'Hot';
                            }
                            
                        } elseif (str_contains($parameter, 'Digital Input') && $statusData['digital_input'] === null) {
                            $statusData['digital_input'] = $value;
                            
                        } elseif (str_contains($parameter, 'Active SIM') && $statusData['active_sim'] === null) {
                            $statusData['active_sim'] = $value;
                        }
                    }
                }
            }
        }
        
        return [
            'device' => $teltonika,
            'status_data' => $statusData,
            'readings' => $latestReadings,
            'is_online' => $teltonika->status === 'online',
        ];
    }
}