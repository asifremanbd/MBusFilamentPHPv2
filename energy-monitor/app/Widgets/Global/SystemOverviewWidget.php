<?php

namespace App\Widgets\Global;

use App\Models\Gateway;
use App\Models\Device;
use App\Models\Reading;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class SystemOverviewWidget extends BaseWidget
{
    protected static ?string $pollingInterval = '30s';
    
    protected function getStats(): array
    {
        return [
            Stat::make('Total Gateways', Gateway::forCurrentEnvironment()->count())
                ->description('Active gateways in system')
                ->descriptionIcon('heroicon-m-server-stack')
                ->color('success'),
                
            Stat::make('Total Devices', Device::count())
                ->description('Connected devices')
                ->descriptionIcon('heroicon-m-cpu-chip')
                ->color('info'),
                
            Stat::make('Current Power', $this->getCurrentPower() . ' kW')
                ->description('Total system power consumption')
                ->descriptionIcon('heroicon-m-bolt')
                ->color('warning'),
                
            Stat::make('Today\'s Energy', $this->getTodayEnergy() . ' kWh')
                ->description('Energy consumed today')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary'),
        ];
    }
    
    private function getCurrentPower(): float
    {
        return Reading::whereNotNull('power_kw')
            ->where('ts', '>=', now()->subMinutes(5))
            ->sum('power_kw'); // Already in kW
    }
    
    private function getTodayEnergy(): float
    {
        return Reading::whereNotNull('energy_kwh')
            ->whereDate('ts', today())
            ->sum('energy_kwh'); // Already in kWh
    }
}