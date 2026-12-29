<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pointage;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Absence;
use App\Models\Conge;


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

    public function pointer(Request $request)
    {
        $lastPointage = Pointage::where(
            'user_id',
            $request->user_id
        )
        ->latest()
        ->first();

        $type = 'entree';

        if (
            $lastPointage &&
            $lastPointage->type === 'entree'
        ) {
            $type = 'sortie';
        }

        $pointage = Pointage::create([
            'user_id' => $request->user_id,
            'type' => $type,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'pointed_at' => now()
        ]);

        return response()->json([
            'message' => 'Pointage enregistré',
            'type' => $type,
            'pointage' => $pointage
        ]);
    }
}