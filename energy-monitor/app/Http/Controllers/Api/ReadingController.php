<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reading;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class ReadingController extends Controller
{
    /**
     * Display a listing of readings.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Reading::with(['device.gateway.site']);

        if ($request->has('device_id')) {
            $query->where('device_id', $request->device_id);
        }

        if ($request->has('site_id')) {
            $query->whereHas('device.gateway', function ($q) use ($request) {
                $q->where('site_id', $request->site_id);
            });
        }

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
            'message' => 'Readings retrieved successfully'
        ]);
    }

    /**
     * Store a newly created reading.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'required|exists:devices,id',
            'ts' => 'required|date',
            'voltage' => 'nullable|numeric|min:0',
            'current' => 'nullable|numeric|min:0',
            'power_kw' => 'nullable|numeric|min:0',
            'energy_kwh' => 'nullable|numeric|min:0',
            'pulse_count' => 'nullable|integer|min:0',
            'raw' => 'nullable|array',
        ]);

        $reading = Reading::create($validated);
        $reading->load(['device.gateway.site']);

        // Log successful reading creation
        Log::info('Reading created successfully', [
            'reading_id' => $reading->id,
            'device_id' => $reading->device_id,
            'ts' => $reading->ts,
        ]);

        // Trigger gateway status update for the device's gateway
        $this->updateGatewayStatus($reading->device_id);

        return response()->json([
            'data' => $reading,
            'message' => 'Reading created successfully'
        ], 201);
    }

    /**
     * Store multiple readings in batch.
     */
    public function storeBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'readings' => 'required|array|max:100', // Max 100 readings per batch
            'readings.*.device_id' => 'required|exists:devices,id',
            'readings.*.ts' => 'required|date',
            'readings.*.voltage' => 'nullable|numeric|min:0',
            'readings.*.current' => 'nullable|numeric|min:0',
            'readings.*.power_kw' => 'nullable|numeric|min:0',
            'readings.*.energy_kwh' => 'nullable|numeric|min:0',
            'readings.*.pulse_count' => 'nullable|integer|min:0',
            'readings.*.raw' => 'nullable|array',
        ]);

        $readings = [];
        foreach ($validated['readings'] as $readingData) {
            $readingData['created_at'] = now();
            $readingData['updated_at'] = now();
            $readings[] = $readingData;
        }

        Reading::insert($readings);

        // Trigger gateway status updates for affected gateways
        $affectedGateways = collect($validated['readings'])
            ->pluck('device_id')
            ->unique()
            ->map(function ($deviceId) {
                $device = \App\Models\Device::find($deviceId);
                return $device ? $device->gateway_id : null;
            })
            ->filter()
            ->unique();

        foreach ($affectedGateways as $gatewayId) {
            Artisan::call('gateway:update-status', ['--gateway-id' => $gatewayId]);
        }

        return response()->json([
            'data' => [
                'count' => count($readings),
                'created_at' => now()
            ],
            'message' => 'Readings created successfully'
        ], 201);
    }

    /**
     * Display the specified reading.
     */
    public function show(Reading $reading): JsonResponse
    {
        $reading->load(['device.gateway.site']);

        return response()->json([
            'data' => $reading,
            'message' => 'Reading retrieved successfully'
        ]);
    }

    /**
     * Update the specified reading.
     */
    public function update(Request $request, Reading $reading): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'sometimes|required|exists:devices,id',
            'ts' => 'sometimes|required|date',
            'voltage' => 'nullable|numeric|min:0',
            'current' => 'nullable|numeric|min:0',
            'power_kw' => 'nullable|numeric|min:0',
            'energy_kwh' => 'nullable|numeric|min:0',
            'pulse_count' => 'nullable|integer|min:0',
            'raw' => 'nullable|array',
        ]);

        $reading->update($validated);
        $reading->load(['device.gateway.site']);

        return response()->json([
            'data' => $reading,
            'message' => 'Reading updated successfully'
        ]);
    }

    /**
     * Remove the specified reading.
     */
    public function destroy(Reading $reading): JsonResponse
    {
        $reading->delete();

        return response()->json([
            'message' => 'Reading deleted successfully'
        ]);
    }

    /**
     * Get aggregated readings data.
     */
    public function aggregate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'sometimes|exists:devices,id',
            'site_id' => 'sometimes|exists:sites,id',
            'from' => 'required|date',
            'to' => 'required|date|after:from',
            'interval' => 'sometimes|in:hour,day,week,month',
        ]);

        $query = Reading::query();

        if (isset($validated['device_id'])) {
            $query->where('device_id', $validated['device_id']);
        }

        if (isset($validated['site_id'])) {
            $query->whereHas('device.gateway', function ($q) use ($validated) {
                $q->where('site_id', $validated['site_id']);
            });
        }

        $query->whereBetween('ts', [$validated['from'], $validated['to']]);

        $aggregated = $query->selectRaw('
            AVG(voltage) as avg_voltage,
            AVG(current) as avg_current,
            AVG(power_kw) as avg_power_kw,
            SUM(energy_kwh) as total_energy_kwh,
            MAX(pulse_count) - MIN(pulse_count) as pulse_diff,
            COUNT(*) as reading_count
        ')->first();

        return response()->json([
            'data' => $aggregated,
            'message' => 'Aggregated readings retrieved successfully'
        ]);
    }

    /**
     * Store a parameter reading from Python poller.
     */
    public function storeParameterReading(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'device_id' => 'required|integer',
                'parameter_type' => 'required|string',
                'value' => 'required|numeric',
                'timestamp' => 'required|date',
            ]);

            // Check if device exists
            $device = Device::find($validated['device_id']);
            if (!$device) {
                return response()->json([
                    'message' => 'Device not found',
                    'device_id' => $validated['device_id']
                ], 404);
            }

            // Create a simple reading
            $reading = Reading::create([
                'device_id' => $validated['device_id'],
                'ts' => $validated['timestamp'],
                'voltage' => $validated['parameter_type'] === 'voltage_l1_n' ? $validated['value'] : null,
                'current' => $validated['parameter_type'] === 'current_l1' ? $validated['value'] : null,
                'power_kw' => $validated['parameter_type'] === 'total_active_power_w' ? $validated['value'] / 1000 : 
                             ($validated['parameter_type'] === 'total_power' ? $validated['value'] : null),
                'energy_kwh' => in_array($validated['parameter_type'], ['total_kwh', 'total_energy', 'energy_kwh']) ? $validated['value'] : null,
                'raw' => $validated,
            ]);

            return response()->json([
                'data' => $reading,
                'message' => 'Parameter reading stored successfully'
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error in storeParameterReading', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Internal server error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update device status from Python poller.
     */
    public function updateDeviceStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'required|integer',
            'status' => 'required|in:online,offline,unknown',
            'ip_address' => 'required|string',
            'port' => 'required|integer',
            'consecutive_failures' => 'required|integer|min:0',
            'total_attempts' => 'required|integer|min:0',
            'total_successes' => 'required|integer|min:0',
            'last_success' => 'nullable|date',
            'last_failure' => 'nullable|date',
            'error_message' => 'nullable|string',
            'timestamp' => 'required|date',
        ]);

        // Find or create device
        $device = Device::find($validated['device_id']);
        if (!$device) {
            Log::warning('Device status update for non-existent device', [
                'device_id' => $validated['device_id'],
                'status' => $validated['status']
            ]);
            
            return response()->json([
                'message' => 'Device not found',
                'device_id' => $validated['device_id']
            ], 404);
        }

        // Update device with status information
        $device->update([
            'status' => $validated['status'],
            'last_seen_at' => $validated['status'] === 'online' ? $validated['timestamp'] : $device->last_seen_at,
            'error_message' => $validated['error_message'],
        ]);

        // Log status changes
        if ($device->wasChanged('status')) {
            Log::info('Device status changed', [
                'device_id' => $device->id,
                'old_status' => $device->getOriginal('status'),
                'new_status' => $device->status,
                'consecutive_failures' => $validated['consecutive_failures'],
                'ip_address' => $validated['ip_address'],
            ]);
        }

        // Update gateway status
        $this->updateGatewayStatus($device->id);

        return response()->json([
            'data' => [
                'device_id' => $device->id,
                'status' => $device->status,
                'updated_at' => $device->updated_at,
            ],
            'message' => 'Device status updated successfully'
        ], 200);
    }

    /**
     * Update gateway status for a specific device
     */
    private function updateGatewayStatus(int $deviceId): void
    {
        try {
            $device = \App\Models\Device::find($deviceId);
            if ($device && $device->gateway_id) {
                // Run the gateway status update command for this specific gateway
                Artisan::call('gateway:update-status', ['--gateway-id' => $device->gateway_id]);
                
                Log::info('Gateway status update triggered', [
                    'device_id' => $deviceId,
                    'gateway_id' => $device->gateway_id,
                ]);
            }
        } catch (\Exception $e) {
            Log::warning('Failed to trigger gateway status update', [
                'device_id' => $deviceId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}