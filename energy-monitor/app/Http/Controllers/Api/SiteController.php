<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SiteController extends Controller
{
    /**
     * Display a listing of sites.
     */
    public function index(): JsonResponse
    {
        $sites = Site::with(['gateways', 'devices'])
            ->withCount(['gateways', 'devices', 'alertEvents'])
            ->get();

        return response()->json([
            'data' => $sites,
            'message' => 'Sites retrieved successfully'
        ]);
    }

    /**
     * Store a newly created site.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'timezone' => 'required|string|max:50',
        ]);

        $site = Site::create($validated);

        return response()->json([
            'data' => $site,
            'message' => 'Site created successfully'
        ], 201);
    }

    /**
     * Display the specified site.
     */
    public function show(Site $site): JsonResponse
    {
        $site->load([
            'gateways.devices',
            'alertRules',
            'alertEvents' => function ($query) {
                $query->where('is_resolved', false)->latest('triggered_at');
            },
            'notificationTargets'
        ]);

        return response()->json([
            'data' => $site,
            'message' => 'Site retrieved successfully'
        ]);
    }

    /**
     * Update the specified site.
     */
    public function update(Request $request, Site $site): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'address' => 'nullable|string|max:500',
            'timezone' => 'sometimes|required|string|max:50',
        ]);

        $site->update($validated);

        return response()->json([
            'data' => $site,
            'message' => 'Site updated successfully'
        ]);
    }

    /**
     * Remove the specified site.
     */
    public function destroy(Site $site): JsonResponse
    {
        $site->delete();

        return response()->json([
            'message' => 'Site deleted successfully'
        ]);
    }

    /**
     * Get site statistics.
     */
    public function stats(Site $site): JsonResponse
    {
        $stats = [
            'gateways_count' => $site->gateways()->count(),
            'devices_count' => $site->devices()->count(),
            'active_alerts' => $site->alertEvents()->where('is_resolved', false)->count(),
            'total_alerts' => $site->alertEvents()->count(),
        ];

        return response()->json([
            'data' => $stats,
            'message' => 'Site statistics retrieved successfully'
        ]);
    }
}