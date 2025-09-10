<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\Register;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UserRegisterStatsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        // Get user statistics
        $totalUsers = User::count();
        $recentUsers = User::where('created_at', '>=', now()->subDays(7))->count();

        // Get register statistics
        $totalRegisters = Register::count();
        $activeRegisters = Register::whereHas('device', function ($query) {
            $query->whereHas('readings', function ($subQuery) {
                $subQuery->where('ts', '>=', now()->subHour());
            });
        })->count();

        return [
            Stat::make('Total Users', $totalUsers)
                ->description($recentUsers . ' new this week')
                ->descriptionIcon('heroicon-o-user-plus')
                ->chart($this->getUserRegistrationChart())
                ->color($totalUsers > 0 ? 'success' : 'gray'),

            Stat::make('Total Registers', $totalRegisters)
                ->description($activeRegisters . ' active in last hour')
                ->descriptionIcon('heroicon-o-cpu-chip')
                ->chart($this->getRegisterTypeChart())
                ->color($totalRegisters > 0 ? 'success' : 'gray'),
        ];
    }

    private function getUserRegistrationChart(): array
    {
        // Get last 7 days of user registrations
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $userCount = User::whereDate('created_at', $date)->count();
            $data[] = $userCount;
        }
        
        return $data;
    }

    private function getRegisterTypeChart(): array
    {
        // Get register counts by type for chart
        $registerTypes = Register::selectRaw('data_type, COUNT(*) as count')
            ->groupBy('data_type')
            ->pluck('count')
            ->values()
            ->toArray();
        
        // Pad with zeros if we have less than 7 data points for chart
        while (count($registerTypes) < 7) {
            $registerTypes[] = 0;
        }
        
        return array_slice($registerTypes, 0, 7);
    }
}