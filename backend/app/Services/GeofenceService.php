<?php

namespace App\Services;

use App\Models\CompanySetting;

class GeofenceService
{
    private const EARTH_RADIUS_METERS = 6371000;

    /** Distance in meters between a position and the company (haversine formula) */
    public function distanceTo(CompanySetting $company, float $latitude, float $longitude): float
    {
        $dLat = deg2rad($company->latitude - $latitude);
        $dLon = deg2rad($company->longitude - $longitude);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($company->latitude)) * sin($dLon / 2) ** 2;

        return self::EARTH_RADIUS_METERS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function isInside(CompanySetting $company, float $latitude, float $longitude): bool
    {
        return $this->distanceTo($company, $latitude, $longitude) <= $company->radius;
    }
}
