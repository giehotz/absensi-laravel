<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('holidays:sync')->monthly()->withoutOverlapping();
Schedule::command('app:backup-database')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('app:cleanup-exports')->dailyAt('02:30')->withoutOverlapping();
