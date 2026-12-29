<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Services\GeofenceService;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function check(Request $request, GeofenceService $geofence)
    {
        $position = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $company = CompanySetting::first();

        if (!$company) {
            return response()->json([
                'authorized' => false,
                'message' => 'Company settings not configured'
            ], 400);
        }

        $distance = $geofence->distanceTo(
            $company,
            $position['latitude'],
            $position['longitude']
        );

        return response()->json([
            'authorized' => $distance <= $company->radius,
            'distance' => round($distance, 2),
            'radius' => $company->radius
        ]);
    }
}
