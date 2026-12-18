<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\{Artisan, Schedule};

use App\Services\AuditLogger;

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


// Run cleanup first to remove old backups
Schedule::command('backup:clean')
    ->daily()
    ->at('01:00')
    ->withoutOverlapping()
    ->onSuccess(function (): void {
        app(AuditLogger::class)->record(
            logName: 'backups',
            event: 'cleanup_succeeded',
            description: 'Completed scheduled backup cleanup.',
        );
    })
    ->onFailure(function (): void {
        app(AuditLogger::class)->record(
            logName: 'backups',
            event: 'cleanup_failed',
            description: 'Scheduled backup cleanup failed.',
        );
    });

// Run the new backup shortly after
Schedule::command('backup:run')
    ->daily()
    ->at('01:30')
    ->withoutOverlapping()
    ->onSuccess(function (): void {
        app(AuditLogger::class)->record(
            logName: 'backups',
            event: 'backup_succeeded',
            description: 'Completed scheduled backup.',
        );
    })
    ->onFailure(function (): void {
        app(AuditLogger::class)->record(
            logName: 'backups',
            event: 'backup_failed',
            description: 'Scheduled backup failed.',
        );
    });

?>