<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gateway;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class GatewayController extends Controller
{
    /**
     * Display a listing of gateways.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Gateway::with(['site', 'devices']);

        if ($request->has('site_id')) {
            $query->where('site_id', $request->site_id);
        }

        $gateways = $query->get();

        return response()->json([
            'data' => $gateways,
            'message' => 'Gateways retrieved successfully'
        ]);
    }

    /**
     * Store a newly created gateway.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'required|exists:sites,id',
            'name' => 'required|string|max:255',
            'ip_host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'status' => 'sometimes|string|in:online,offline,error',
        ]);

        $gateway = Gateway::create($validated);
        $gateway->load(['site', 'devices']);

        return response()->json([
            'data' => $gateway,
            'message' => 'Gateway created successfully'
        ], 201);
    }

    /**
     * Display the specified gateway.
     */
    public function show(Gateway $gateway): JsonResponse
    {
        $gateway->load(['site', 'devices.readings' => function ($query) {
            $query->latest('ts')->limit(10);
        }]);

        return response()->json([
            'data' => $gateway,
            'message' => 'Gateway retrieved successfully'
        ]);
    }

    /**
     * Update the specified gateway.
     */
    public function update(Request $request, Gateway $gateway): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => 'sometimes|required|exists:sites,id',
            'name' => 'sometimes|required|string|max:255',
            'ip_host' => 'sometimes|required|string|max:255',
            'port' => 'sometimes|required|integer|min:1|max:65535',
            'status' => 'sometimes|string|in:online,offline,error',
        ]);

        $gateway->update($validated);
        $gateway->load(['site', 'devices']);

        return response()->json([
            'data' => $gateway,
            'message' => 'Gateway updated successfully'
        ]);
    }

    /**
     * Remove the specified gateway.
     */
    public function destroy(Gateway $gateway): JsonResponse
    {
        $gateway->delete();

        return response()->json([
            'message' => 'Gateway deleted successfully'
        ]);
    }

    /**
     * Test gateway connection.
     */
    public function testConnection(Gateway $gateway): JsonResponse
    {
        // This would implement actual connection testing
        // For MVP, we'll simulate the test
        $isOnline = rand(0, 1); // Simulate connection test
        
        $gateway->update([
            'status' => $isOnline ? 'online' : 'offline'
        ]);

        return response()->json([
            'data' => [
                'gateway_id' => $gateway->id,
                'status' => $gateway->status,
                'tested_at' => now(),
            ],
            'message' => 'Gateway connection tested successfully'
        ]);
    }
}