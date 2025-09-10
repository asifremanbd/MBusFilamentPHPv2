<?php

namespace App\Http\Controllers;

use App\Filament\Components\EnvironmentSwitcher;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EnvironmentController extends Controller
{
    public function switch(Request $request): JsonResponse
    {
        try {
            EnvironmentSwitcher::switchEnvironment();
            
            return response()->json([
                'success' => true,
                'message' => 'Environment switched successfully',
                'current_mode' => EnvironmentSwitcher::getCurrentMode()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to switch environment: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getCurrentMode(): JsonResponse
    {
        return response()->json([
            'mode' => EnvironmentSwitcher::getCurrentMode()
        ]);
    }
}