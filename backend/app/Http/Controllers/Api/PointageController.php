<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pointage;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Absence;
use App\Models\Conge;
use App\Models\CompanySetting;
use App\Models\QrCode;
use App\Services\GeofenceService;


class PointageController extends Controller
{

  public function workedHours($userId)
{
    $pointages = Pointage::where(
        'user_id',
        $userId
    )
    ->whereDate(
        'pointed_at',
        today()
    )
    ->orderBy('pointed_at')
    ->get();

    $totalMinutes = 0;
    $missingExit = false;

    for (
        $i = 0;
        $i < count($pointages);
        $i += 2
    ) {

        // Entrée sans sortie
        if (!isset($pointages[$i + 1])) {

            $missingExit = true;

            break;
        }

        $entree = Carbon::parse(
            $pointages[$i]->pointed_at
        );

        $sortie = Carbon::parse(
            $pointages[$i + 1]->pointed_at
        );

        $totalMinutes += (int)
            $entree->diffInMinutes(
                $sortie
            );
    }

    $missingMinutes = max(
        0,
        480 - $totalMinutes
    );

    return response()->json([
        'hours' => floor($totalMinutes / 60),
        'minutes' => $totalMinutes % 60,

        'missing_hours' =>
            floor($missingMinutes / 60),

        'missing_minutes' =>
            $missingMinutes % 60,

        'missing_exit' =>
            $missingExit,

        'total_minutes' =>
            (int)$totalMinutes
    ]);
}


    public function generateTodayAbsences()
{
    $users = User::where(
        'role',
        'employee'
    )->get();

    foreach ($users as $user) {

        $hasPointage =
            Pointage::where(
                'user_id',
                $user->id
            )
            ->whereDate(
                'pointed_at',
                today()
            )
            ->exists();

        if ($hasPointage) {
            continue;
        }

        $hasConge =
            Conge::where(
                'user_id',
                $user->id
            )
            ->where(
                'statut',
                'valide'
            )
            ->whereDate(
                'date_debut',
                '<=',
                today()
            )
            ->whereDate(
                'date_fin',
                '>=',
                today()
            )
            ->exists();

        if ($hasConge) {
            continue;
        }

        Absence::firstOrCreate([
            'user_id' => $user->id,
            'date' => today()
        ]);
    }

    return response()->json([
        'message' => 'Absences générées'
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
