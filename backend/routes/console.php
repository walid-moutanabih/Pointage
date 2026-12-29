<?php

use App\Services\AbsenceGenerator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('absences:generate', function (AbsenceGenerator $generator) {
    $count = $generator->generateForToday();

    $this->info("{$count} absence(s) created");
})->purpose('Record an absence for each employee who did not scan today');

// Late in the evening, so that nobody is marked absent before arriving
Schedule::command('absences:generate')->weekdays()->dailyAt('23:00');
