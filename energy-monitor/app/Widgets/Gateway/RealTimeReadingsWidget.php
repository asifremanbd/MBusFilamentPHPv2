<?php

namespace App\Widgets\Gateway;

use App\Models\Device;
use App\Models\Reading;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class RealTimeReadingsWidget extends ChartWidget
{
    protected static ?string $heading = 'Real-time Power Readings';
    
    protected static ?string $pollingInterval = '15s';
    
    protected static ?int $sort = 2;
    
    protected function getData(): array
    {
        // Get power readings from the last hour
        $readings = Reading::whereNotNull('power_kw')
            ->where('ts', '>=', now()->subHour())
            ->with('device')
            ->orderBy('ts')
            ->get()
            ->groupBy('device_id');
        
        $datasets = [];
        $labels = [];
        
        // Generate time labels for the last hour (every 5 minutes)
        for ($i = 12; $i >= 0; $i--) {
            $labels[] = now()->subMinutes($i * 5)->format('H:i');
        }
        
        // Create dataset for each device
        foreach ($readings as $deviceId => $deviceReadings) {
            $device = Device::find($deviceId);
            if (!$device) continue;
            
            $data = array_fill(0, 13, 0);
            
            foreach ($deviceReadings as $reading) {
                $minutesAgo = now()->diffInMinutes($reading->ts);
                $index = 12 - intval($minutesAgo / 5);
                if ($index >= 0 && $index < 13) {
                    $data[$index] = $reading->power_kw; // Already in kW
                }
            }
            
            $datasets[] = [
                'label' => $device->name,
                'data' => $data,
                'borderColor' => $this->getRandomColor(),
                'backgroundColor' => 'transparent',
            ];
        }
        
        return [
            'datasets' => $datasets,
            'labels' => $labels,
        ];
    }
    
    protected function getType(): string
    {
        return 'line';
    }
    
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => 'Power (kW)'
                    ]
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Time'
                    ]
                ]
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top'
                ]
            ]
        ];
    }
    
    private function getRandomColor(): string
    {
        $colors = [
            '#3B82F6', // Blue
            '#EF4444', // Red
            '#10B981', // Green
            '#F59E0B', // Yellow
            '#8B5CF6', // Purple
            '#06B6D4', // Cyan
            '#F97316', // Orange
            '#84CC16', // Lime
        ];
        
        return $colors[array_rand($colors)];
    }
}