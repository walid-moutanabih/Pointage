<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function check(Request $request)
    {
        $company = CompanySetting::first();

        if (!$company) {
            return response()->json([
                'authorized' => false,
                'message' => 'Company settings not configured'
            ], 400);
        }

        $distance = $this->calculateDistance(
            $request->latitude,
            $request->longitude,
            $company->latitude,
            $company->longitude
        );

        return response()->json([
            'authorized' => $distance <= $company->radius,
            'distance' => round($distance, 2),
            'radius' => $company->radius
        ]);
    }

    private function calculateDistance(
        $lat1,
        $lon1,
        $lat2,
        $lon2
    ) {
        $earthRadius = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a =
            sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) *
            cos(deg2rad($lat2)) *
            sin($dLon / 2) *
            sin($dLon / 2);

        $c = 2 * atan2(
            sqrt($a),
            sqrt(1 - $a)
        );

        return $earthRadius * $c;
    }
}