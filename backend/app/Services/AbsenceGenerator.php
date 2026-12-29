<?php

namespace App\Services;

use App\Models\Absence;
use App\Models\Conge;
use App\Models\Pointage;
use App\Models\User;

class AbsenceGenerator
{
    /**
     * Records an absence for each employee who did not scan today and is not on
     * approved leave. Running it twice does not create duplicates.
     *
     * @return int number of absences created
     */
    public function generateForToday(): int
    {
        $today = today()->toDateString();

        $present = Pointage::whereDate('pointed_at', $today)->pluck('user_id');

        $onLeave = Conge::where('statut', 'valide')
            ->whereDate('date_debut', '<=', $today)
            ->whereDate('date_fin', '>=', $today)
            ->pluck('user_id');

        $alreadyRecorded = Absence::whereDate('date', $today)->pluck('user_id');

        $absentIds = User::where('role', 'employee')
            ->whereNotIn('id', $present->concat($onLeave)->concat($alreadyRecorded))
            ->pluck('id');

        foreach ($absentIds as $userId) {
            Absence::create(['user_id' => $userId, 'date' => $today]);
        }

        return $absentIds->count();
    }
}
