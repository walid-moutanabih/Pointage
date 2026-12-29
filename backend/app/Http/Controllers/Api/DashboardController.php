<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Pointage;
use App\Models\Conge;
use App\Models\Absence;
use App\Services\WorkTimeService;

class DashboardController extends Controller
{

public function employee($id, WorkTimeService $workTime)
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

    $workedMinutes = $workTime->workedMinutes($todayPointages);
    $missingMinutes = $workTime->missingMinutes($workedMinutes);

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
            $workTime->format($workedMinutes),

        'missing_today' =>
            $workTime->format($missingMinutes),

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
