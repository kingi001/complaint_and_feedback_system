<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\{Artisan, Schedule};

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Example A: Check every minute for complaints resolved at least 30 minutes ago
Schedule::command('app:complaints:auto-close --minutes=30')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

// Example B: Check hourly for complaints resolved at least 6 hours ago
Schedule::command('app:complaints:auto-close --hours=6')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();

// Example C: Check daily for complaints resolved at least 3 day ago
Schedule::command('app:complaints:auto-close --days=3')
    ->dailyAt('01:00')
    ->withoutOverlapping()
    ->onOneServer();

?>