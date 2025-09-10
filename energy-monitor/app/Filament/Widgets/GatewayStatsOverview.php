<?php

namespace App\Filament\Widgets;

use App\Models\Gateway;
use App\Models\Device;
use App\Models\AlertEvent;
use App\Models\Reading;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GatewayStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;
    
    public ?int $gatewayId = null;

    public function mount($gatewayId = null): void
    {
        $this->gatewayId = $gatewayId;
    }

    protected function getStats(): array
    {
        $gateway = $this->gatewayId ? Gateway::find($this->gatewayId) : Gateway::first();
        
        if (!$gateway) {
            return [
                Stat::make('No Gateway Selected', '0')
                    ->description('Please select a gateway to view statistics')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning'),
            ];
        }
        
        // Get device count for this gateway
        $deviceCount = $gateway->devices()->count();
        
        // Get active devices (devices with recent readings in last hour)
        $activeDevices = $gateway->devices()
            ->whereHas('readings', function ($query) {
                $query->where('ts', '>=', now()->subHour());
            })
            ->count();
        
        // Get active alerts for this gateway
        $gatewayAlerts = AlertEvent::whereIn('device_id', $gateway->devices()->pluck('id'))
            ->where('is_resolved', false)
            ->count();

        // Get total gateway count
        $totalGateways = Gateway::count();
        $onlineGateways = Gateway::where('status', 'online')->count();



        return [
            Stat::make('Connected Gateways', $totalGateways)
                ->description($onlineGateways . ' online gateways')
                ->descriptionIcon('heroicon-o-server')
                ->color($onlineGateways > 0 ? 'success' : 'danger')
                ->icon('heroicon-o-wifi'),

            Stat::make('Connected Devices', $deviceCount)
                ->description($activeDevices . ' active in last hour')
                ->descriptionIcon('heroicon-o-device-phone-mobile')
                ->chart($this->getDeviceActivityChart($gateway))
                ->color($activeDevices === $deviceCount ? 'success' : 'warning'),

            Stat::make('Active Alerts', $gatewayAlerts)
                ->description('Unresolved alerts')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color($gatewayAlerts > 0 ? ($gatewayAlerts > 5 ? 'danger' : 'warning') : 'success'),

            Stat::make('Total Readings', $this->getTotalReadings($gateway))
                ->description('Last 24 hours')
                ->descriptionIcon('heroicon-o-chart-bar')
                ->chart($this->getReadingsChart($gateway))
                ->color('info'),
        ];
    }

    private function getGatewayStatusColor(Gateway $gateway): string
    {
        return match ($gateway->status) {
            'online' => 'success',
            'offline' => 'danger',
            'maintenance' => 'warning',
            default => 'gray',
        };
    }

    private function getTotalReadings(Gateway $gateway): int
    {
        return Reading::whereIn('device_id', $gateway->devices()->pluck('id'))
            ->where('ts', '>=', now()->subDay())
            ->count();
    }

    private function getDeviceActivityChart(Gateway $gateway): array
    {
        // Get last 7 days of device activity
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $activeCount = $gateway->devices()
                ->whereHas('readings', function ($query) use ($date) {
                    $query->whereDate('ts', $date);
                })
                ->count();
            $data[] = $activeCount;
        }
        
        return $data;
    }

    private function getReadingsChart(Gateway $gateway): array
    {
        // Get last 7 days of readings count
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $readingsCount = Reading::whereIn('device_id', $gateway->devices()->pluck('id'))
                ->whereDate('ts', $date)
                ->count();
            $data[] = $readingsCount;
        }
        
        return $data;
    }
}
