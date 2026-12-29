<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Pointage;
use App\Models\Conge;
use App\Models\Absence;
use Carbon\Carbon;

class DashboardController extends Controller
{

public function employee($id)
{
    $user = User::findOrFail($id);

    $todayPointages = Pointage::where(
        'user_id',
        $id
    )
    ->whereDate(
        'pointed_at',
        today()
    )
    ->orderBy('pointed_at')
    ->get();

    $presentToday =
        $todayPointages->count() > 0;

    $lastPointage = Pointage::where(
        'user_id',
        $id
    )
    ->latest('pointed_at')
    ->first();

    $currentlyInside =
        $lastPointage &&
        $lastPointage->type === 'entree';

    $totalMinutes = 0;

    for (
        $i = 0;
        $i < count($todayPointages);
        $i += 2
    ) {

        if (!isset($todayPointages[$i + 1])) {
            break;
        }

        $entry = Carbon::parse(
            $todayPointages[$i]->pointed_at
        );

        $exit = Carbon::parse(
            $todayPointages[$i + 1]->pointed_at
        );

        $totalMinutes +=
            $entry->diffInMinutes($exit);
    }

    $missingMinutes = max(
        0,
        480 - $totalMinutes
    );

    $totalAbsences = Absence::where(
        'user_id',
        $id
    )->count();

    return response()->json([
        'present_today' =>
            $presentToday,

        'currently_inside' =>
            $currentlyInside,

        'worked_today' =>
            floor($totalMinutes / 60)
            . "h" .
            ($totalMinutes % 60),

        'missing_today' =>
            floor($missingMinutes / 60)
            . "h" .
            ($missingMinutes % 60),

        'leave_balance' =>
            $user->leave_balance,

        'total_absences' =>
            $totalAbsences
    ]);
}

    public function admin()
{
    $totalEmployees = User::where(
        'role',
        'employee'
    )->count();

    $pointedToday = Pointage::whereDate(
        'pointed_at',
        today()
    )
    ->distinct('user_id')
    ->count('user_id');

    $notPointedToday =
        $totalEmployees - $pointedToday;

    $presentToday = $pointedToday;

    $absentToday = Absence::whereDate(
        'date',
        today()
    )->count();

    $pendingLeaves = Conge::where(
        'statut',
        'en_attente'
    )->count();

    $pendingJustifications = Absence::where(
        'status',
        'en_attente'
    )->count();

    $activeEmployees = 0;

    $employees = User::where(
        'role',
        'employee'
    )->get();

    foreach ($employees as $employee) {

        $count = Pointage::where(
            'user_id',
            $employee->id
        )
        ->whereDate(
            'pointed_at',
            today()
        )
        ->count();

        if ($count % 2 !== 0) {
            $activeEmployees++;
        }
    }

    return response()->json([
        'total_employees' =>
            $totalEmployees,

        'present_today' =>
            $presentToday,

        'absent_today' =>
            $absentToday,

        'pointed_today' =>
            $pointedToday,

        'not_pointed_today' =>
            $notPointedToday,

        'pending_leaves' =>
            $pendingLeaves,

        'pending_justifications' =>
            $pendingJustifications,

        'active_employees' =>
            $activeEmployees
    ]);
}
}