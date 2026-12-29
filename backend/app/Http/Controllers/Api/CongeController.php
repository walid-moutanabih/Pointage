<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Conge;


class CongeController extends Controller
{
  public function store(Request $request)
{
    $conge = Conge::create([
        'user_id' => $request->user_id,
        'date_debut' => $request->date_debut,
        'date_fin' => $request->date_fin,
        'type' => $request->type,
        'statut' => 'en_attente'
    ]);

    return response()->json($conge);
}  

public function index()
{
    return Conge::with('user')
        ->where('statut', 'en_attente')
        ->get();
}

public function employeeConges($userId)
{
    return Conge::where('user_id', $userId)->get();
}

public function validateConge($id)
{
    $conge = Conge::findOrFail($id);

    if ($conge->statut === 'valide') {

        return response()->json([
            'message' => 'Ce congé est déjà validé'
        ], 400);
    }

    $user = $conge->user;

    $days = \Carbon\Carbon::parse(
        $conge->date_debut
    )->diffInDays(
        \Carbon\Carbon::parse(
            $conge->date_fin
        )
    ) + 1;

    if ($conge->type === 'annuel') {

        if ($user->leave_balance < $days) {

            return response()->json([
                'message' => 'Solde de congé insuffisant'
            ], 400);
        }

        $user->decrement(
            'leave_balance',
            $days
        );
    }

    $conge->update([
        'statut' => 'valide'
    ]);

    return response()->json([
        'message' => 'Congé validé',
        'type' => $conge->type,
        'days' => $days,
        'remaining_leave_days' =>
            $user->fresh()->leave_balance
    ]);
}

public function refuseConge($id)
{
    $conge = Conge::findOrFail($id);

    $conge->update([
        'statut' => 'refuse'
    ]);

    return response()->json([
        'message' => 'Congé refusé'
    ]);
}




}
