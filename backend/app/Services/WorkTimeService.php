<?php

namespace App\Services;

use Illuminate\Support\Collection;

class WorkTimeService
{
    /** Length of a full working day: 8 hours */
    public const DAILY_MINUTES = 480;

    /**
     * Adds up the time between each entry and the exit that follows it.
     *
     * @param  Collection  $pointages  scans of one employee for one day, oldest first
     */
    public function workedMinutes(Collection $pointages): int
    {
        $total = 0;
        $entry = null;

        foreach ($pointages as $pointage) {
            if ($pointage->type === 'entree') {
                $entry = $pointage->pointed_at;
            } elseif ($entry !== null) {
                $total += (int) $entry->diffInMinutes($pointage->pointed_at);
                $entry = null;
            }
        }

        return $total;
    }

    public function missingMinutes(int $workedMinutes): int
    {
        return max(0, self::DAILY_MINUTES - $workedMinutes);
    }

    /** 125 minutes => "2h5" */
    public function format(int $minutes): string
    {
        return intdiv($minutes, 60).'h'.($minutes % 60);
    }
}
