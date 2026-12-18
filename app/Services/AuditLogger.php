<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;
use Spatie\Activitylog\Facades\Activity;

class AuditLogger
{
    public function record(
        string $logName,
        string $event,
        string $description,
        ?Model $subject = null,
        ?Model $causer = null,
        array $properties = [],
    ): void {
        try {
            $logger = Activity::useLog($logName)
                ->event($event)
                ->withProperties($properties);

            if ($causer !== null) {
                $logger->causedBy($causer);
            } elseif (auth()->check()) {
                $logger->causedBy(auth()->user());
            }

            if ($subject !== null) {
                $logger->performedOn($subject);
            }

            $logger->log($description);
        } catch (Throwable $exception) {
            Log::warning('AuditLogger failed to write activity log.', [
                'log_name' => $logName,
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}