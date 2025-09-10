<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Gateway;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DeviceController extends Controller
{
    /**
     * Display a listing of devices.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Device::with(['gateway.site']);

        if ($request->has('gateway_id')) {
            $query->where('gateway_id', $request->gateway_id);
        }

        if ($request->has('site_id')) {
            $query->whereHas('gateway', function ($q) use ($request) {
                $q->where('site_id', $request->site_id);
            });
        }

        $devices = $query->get();

        return response()->json([
            'data' => $devices,
            'message' => 'Devices retrieved successfully'
        ]);
    }

    /**
     * Get device configurations for Python Modbus poller
     */
    public function getPollerConfig(Request $request): JsonResponse
    {
        $gateways = Gateway::with(['devices' => function ($query) {
            $query->where('status', 'active')
                  ->whereNotNull('register_map');
        }])->get();

        $configurations = [];

        foreach ($gateways as $gateway) {
            foreach ($gateway->devices as $device) {
                $registerMap = is_string($device->register_map) 
                    ? json_decode($device->register_map, true) 
                    : $device->register_map;

                if (!$registerMap || !is_array($registerMap)) {
                    continue;
                }

                $registers = [];
                foreach ($registerMap as $register) {
                    $registers[] = [
                        'address' => $register['address'] ?? 0,
                        'parameter' => $register['parameter'] ?? '',
                        'data_type' => $register['data_type'] ?? 'float',
                        'scale' => $register['scale'] ?? 1.0,
                        'unit' => $register['unit'] ?? '',
                        'description' => $register['description'] ?? ''
                    ];
                }

                $configurations[] = [
                    'device_id' => $device->id,
                    'ip' => $gateway->ip_host,
                    'port' => $gateway->port,
                    'slave_id' => $gateway->server_id,
                    'timeout' => 10,
                    'registers' => $registers
                ];
            }
        }

        return response()->json($configurations);
    }

    /**
     * Store a newly created device.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'gateway_id' => 'required|exists:gateways,id',
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'server_id' => 'required|integer|min:1|max:255',
            'register_map' => 'nullable|array',
        ]);

        $device = Device::create($validated);
        $device->load(['gateway.site']);

        return response()->json([
            'data' => $device,
            'message' => 'Device created successfully'
        ], 201);
    }

    /**
     * Display the specified device.
     */
    public function show(Device $device): JsonResponse
    {
        $device->load([
            'gateway.site',
            'readings' => function ($query) {
                $query->latest('ts')->limit(50);
            }
        ]);

        return response()->json([
            'data' => $device,
            'message' => 'Device retrieved successfully'
        ]);
    }

    /**
     * Update the specified device.
     */
    public function update(Request $request, Device $device): JsonResponse
    {
        $validated = $request->validate([
            'gateway_id' => 'sometimes|required|exists:gateways,id',
            'name' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|string|max:100',
            'server_id' => 'sometimes|required|integer|min:1|max:255',
            'register_map' => 'nullable|array',
        ]);

        $device->update($validated);
        $device->load(['gateway.site']);

        return response()->json([
            'data' => $device,
            'message' => 'Device updated successfully'
        ]);
    }

    /**
     * Remove the specified device.
     */
    public function destroy(Device $device): JsonResponse
    {
        $device->delete();

        return response()->json([
            'message' => 'Device deleted successfully'
        ]);
    }

    /**
     * Get device readings.
     */
    public function readings(Device $device, Request $request): JsonResponse
    {
        $query = $device->readings();

        if ($request->has('from')) {
            $query->where('ts', '>=', $request->from);
        }

        if ($request->has('to')) {
            $query->where('ts', '<=', $request->to);
        }

        $limit = min($request->get('limit', 100), 1000); // Max 1000 readings
        $readings = $query->latest('ts')->limit($limit)->get();

        return response()->json([
            'data' => $readings,
            'message' => 'Device readings retrieved successfully'
        ]);
    }

    /**
     * Get device latest reading.
     */
    public function latestReading(Device $device): JsonResponse
    {
        $reading = $device->readings()->latest('ts')->first();

        return response()->json([
            'data' => $reading,
            'message' => 'Latest reading retrieved successfully'
        ]);
    }
}