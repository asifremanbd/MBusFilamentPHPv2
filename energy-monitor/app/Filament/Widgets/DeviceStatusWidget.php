<?php

namespace App\Filament\Widgets;

use App\Models\Device;
use App\Models\Gateway;
use App\Models\Reading;
use App\Models\AlertEvent;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;

class DeviceStatusWidget extends Widget implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;
    
    protected static string $view = 'filament.widgets.device-status-widget';
    protected static ?int $sort = 4;
    protected int | string | array $columnSpan = 'full';
    
    public ?int $gatewayId = null;
    
    protected $listeners = ['refresh-device' => 'refreshDevice'];

    public function mount($gatewayId = null): void
    {
        $this->gatewayId = $gatewayId;
    }

    public function refresh()
    {
        // This method will be called to refresh the widget data
        // Livewire will automatically re-render the component
    }
    
    public function refreshDevice($deviceId = null)
    {
        // Refresh the widget data - Livewire will automatically re-render
        $this->refresh();
    }

    public function refreshAction(): Action
    {
        return Action::make('refresh')
            ->icon('heroicon-o-arrow-path')
            ->iconButton()
            ->color('gray')
            ->size('sm')
            ->tooltip('Refresh data')
            ->action(function () {
                // Call the refresh method to update data
                $this->refresh();
            });
    }

    public function switchGateway($gatewayId)
    {
        $this->gatewayId = $gatewayId;
        $this->refresh();
    }

    public function getViewData(): array
    {
        $gateway = $this->gatewayId ? Gateway::find($this->gatewayId) : Gateway::first();
        $allGateways = Gateway::all();
        
        if (!$gateway) {
            return [
                'devices' => collect(),
                'allGateways' => $allGateways,
                'gateway' => null
            ];
        }

        $devices = $gateway->devices()->with(['readings' => function ($query) {
            $query->latest('ts')->limit(1);
        }])->get();

        $deviceData = $devices->map(function ($device) {
            // Get device registers from database
            $registers = $device->registers()->get();
            
            // Get latest readings for each parameter type
            $latestVoltage = $device->readings()
                ->whereNotNull('voltage')
                ->orderBy('ts', 'desc')
                ->first();
                
            $latestCurrent = $device->readings()
                ->whereNotNull('current')
                ->orderBy('ts', 'desc')
                ->first();
                
            $latestPower = $device->readings()
                ->whereNotNull('power_kw')
                ->orderBy('ts', 'desc')
                ->first();
                
            $latestEnergy = $device->readings()
                ->whereNotNull('energy_kwh')
                ->orderBy('ts', 'desc')
                ->first();

            // Use device status from Python polling service instead of checking recent readings
            $isOnline = $device->status === 'online';

            // Get active alerts count
            $activeAlerts = AlertEvent::where('device_id', $device->id)
                ->where('is_resolved', false)
                ->count();

            // Get recent readings for trend (all readings)
            $recentReadings = $device->readings()
                ->orderBy('ts', 'desc')
                ->limit(10)
                ->get();

            return [
                'device' => $device,
                'registers' => $registers,
                'isOnline' => $isOnline,
                'latestReadings' => $recentReadings,
                'lastReading' => $latestVoltage ?? $latestCurrent ?? $latestPower ?? $latestEnergy,
                'activeAlerts' => $activeAlerts,
                'powerKw' => $latestPower?->power_kw ?? 0,
                'energyKwh' => $latestEnergy?->energy_kwh ?? 0,
                'voltage' => $latestVoltage?->voltage ?? 0,
                'current' => $latestCurrent?->current ?? 0,
            ];
        });

        return [
            'gateway' => $gateway,
            'devices' => $deviceData,
            'allGateways' => $allGateways,
        ];
    }
}