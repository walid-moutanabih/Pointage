<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Pointage;
use App\Services\WorkTimeService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, WorkTimeService $workTime)
    {
        $date = $request->date
            ? Carbon::parse($request->date)
            : today();

        $employeeId = $request->employee_id;

        $query = User::where(
            'role',
            'employee'
        );

        if ($employeeId) {
            $query->where(
                'id',
                $employeeId
            );
        }

        $employees = $query
    ->whereDate(
        'created_at',
        '<=',
        $date
    )
    ->get();

        $report = [];

        foreach ($employees as $employee) {

            $pointages = Pointage::where(
                'user_id',
                $employee->id
            )
            ->whereDate(
                'pointed_at',
                $date
            )
            ->orderBy(
                'pointed_at'
            )
            ->get();

            $workedMinutes = $workTime->workedMinutes($pointages);

            $absence =
                $pointages->count() === 0;

            $retard = false;

            $firstEntry = null;
            $lastExit = null;

            if (
                $pointages->count() > 0
            ) {

                $firstPointage =
                    Carbon::parse(
                        $pointages
                        ->first()
                        ->pointed_at
                    );

                $firstEntry =
                    $firstPointage->format(
                        'H:i'
                    );

                $retard =
                    $firstPointage->hour > 8
                    ||
                    (
                        $firstPointage->hour == 8
                        &&
                        $firstPointage->minute > 0
                    );

                if (
                    $pointages->count() % 2 == 0
                ) {

                    $lastExit =
                        Carbon::parse(
                            $pointages
                            ->last()
                            ->pointed_at
                        )->format(
                            'H:i'
                        );
                }
            }

            $missingMinutes = $workTime->missingMinutes($workedMinutes);

            $status =
                $absence
                ? 'Absent'
                : (
                    $missingMinutes === 0
                    ? 'Complet'
                    : 'Heures manquantes'
                );

            $report[] = [
                'employee_id' =>
                    $employee->id,

                'employee' =>
                    $employee->name,

                'date' =>
                    $date->format(
                        'Y-m-d'
                    ),

                'first_entry' =>
                    $firstEntry,

                'last_exit' =>
                    $lastExit,

                'worked_hours' =>
                    $workTime->format($workedMinutes),

                'missing_hours' =>
                    $workTime->format($missingMinutes),

                'retard' =>
                    $retard,

                'absence' =>
                    $absence,

                'status' =>
                    $status
            ];
        }

        return response()->json(
            $report
        );
    }
}
