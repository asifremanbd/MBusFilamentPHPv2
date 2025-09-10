<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Gateway;
use App\Models\Device;
use App\Models\Site;
use App\Models\Reading;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display the global dashboard.
     */
    public function globalDashboard(Request $request)
    {
        // Get summary statistics
        $totalSites = Site::count();
        $totalGateways = Gateway::count();
        $totalDevices = Device::count();
        $onlineGateways = Gateway::where('status', 'online')->count();
        
        // Get recent readings count
        $recentReadings = Reading::where('ts', '>=', now()->subHours(24))->count();
        
        // Get gateways with their sites for navigation
        $gateways = Gateway::with('site')->get();
        
        return view('dashboard.global', compact(
            'totalSites',
            'totalGateways', 
            'totalDevices',
            'onlineGateways',
            'recentReadings',
            'gateways'
        ));
    }
}