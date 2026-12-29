<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Conge;


class CongeController extends Controller
{
  public function store(Request $request)
{
    $data = $request->validate([
        'date_debut' => 'required|date_format:Y-m-d|after_or_equal:today',
        'date_fin' => 'required|date_format:Y-m-d|after_or_equal:date_debut',
        'type' => 'required|in:annuel,maladie,maternite,exceptionnel',
    ], [
        'date_debut.after_or_equal' => 'Impossible de demander un congé dans une date passée',
        'date_fin.after_or_equal' => 'La date de fin doit être supérieure à la date de début',
        'type.in' => 'Type de congé invalide',
    ]);

    // The employee comes from the login token, not from the request
    $conge = Conge::create([
        ...$data,
        'user_id' => $request->user()->id,
        'statut' => 'en_attente',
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
