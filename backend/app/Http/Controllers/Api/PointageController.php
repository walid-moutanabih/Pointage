<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pointage;
use Illuminate\Http\Request;
use App\Models\CompanySetting;
use App\Models\QrCode;
use App\Services\GeofenceService;
use App\Services\WorkTimeService;


class PointageController extends Controller
{
    public function workedHours($userId, WorkTimeService $workTime)
    {
        $pointages = Pointage::where('user_id', $userId)
            ->whereDate('pointed_at', today())
            ->orderBy('pointed_at')
            ->get();

        $worked = $workTime->workedMinutes($pointages);
        $missing = $workTime->missingMinutes($worked);

        return response()->json([
            'hours' => intdiv($worked, 60),
            'minutes' => $worked % 60,
            'missing_hours' => intdiv($missing, 60),
            'missing_minutes' => $missing % 60,
            'missing_exit' => $pointages->last()?->type === 'entree',
            'total_minutes' => $worked
        ]);
    }

   public function history($userId)
{
    $pointages = Pointage::where(
        'user_id',
        $userId
    )
    ->orderByDesc('pointed_at')
    ->get();

    return response()->json(
        $pointages
    );
}

    public function pointer(Request $request, GeofenceService $geofence)
    {
        $data = $request->validate([
            'code' => 'required|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        // The browser checks these too, but only the server can be trusted
        if (!QrCode::findValid($data['code'])) {
            return response()->json([
                'message' => 'QR invalide ou expiré'
            ], 400);
        }

        $company = CompanySetting::first();

        if (!$company) {
            return response()->json([
                'message' => "La zone de l'entreprise n'est pas configurée"
            ], 400);
        }

        if (!$geofence->isInside($company, $data['latitude'], $data['longitude'])) {
            return response()->json([
                'message' => 'Hors zone autorisée'
            ], 403);
        }

        // The employee comes from the login token, not from the request
        $userId = $request->user()->id;

        // Only today's scans count: a forgotten exit yesterday must not turn
        // this morning's entry into an exit
        $lastPointage = Pointage::where('user_id', $userId)
            ->whereDate('pointed_at', today())
            ->latest('pointed_at')
            ->latest('id')
            ->first();

        $type = $lastPointage?->type === 'entree' ? 'sortie' : 'entree';

        $pointage = Pointage::create([
            'user_id' => $userId,
            'type' => $type,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'pointed_at' => now()
        ]);

        return response()->json([
            'message' => 'Pointage enregistré',
            'type' => $type,
            'pointage' => $pointage
        ]);
    }
}
