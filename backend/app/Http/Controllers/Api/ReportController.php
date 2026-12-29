<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Pointage;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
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

            $totalMinutes = 0;

            for (
                $i = 0;
                $i < count($pointages);
                $i += 2
            ) {

                if (
                    !isset(
                        $pointages[$i + 1]
                    )
                ) {
                    break;
                }

                $entree = Carbon::parse(
                    $pointages[$i]
                    ->pointed_at
                );

                $sortie = Carbon::parse(
                    $pointages[$i + 1]
                    ->pointed_at
                );

                $totalMinutes +=
                    $entree->diffInMinutes(
                        $sortie
                    );
            }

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

            $missingMinutes =
                max(
                    0,
                    480 - $totalMinutes
                );

            $status =
                $absence
                ? 'Absent'
                : (
                    $totalMinutes >= 480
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
                    floor(
                        $totalMinutes / 60
                    ) . 'h' .
                    ($totalMinutes % 60),

                'missing_hours' =>
                    floor(
                        $missingMinutes / 60
                    ) . 'h' .
                    ($missingMinutes % 60),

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