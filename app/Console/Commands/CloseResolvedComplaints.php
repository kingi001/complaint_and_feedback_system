<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\{Description, Signature};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

use App\Models\Complaint;

#[Signature('app:complaints:auto-close {--days= : Days after resolution before auto-closing} {--hours= : Hours after resolution before auto-closing} {--minutes= : Minutes after resolution before auto-closing}')]
#[Description('Automatically transition resolved complaints to closed after a specified period')]
class CloseResolvedComplaints extends Command
{
    public function handle(): int
    {
        [$amount, $unit, $cutoff] = $this->resolveCutoff();

        // Use 'resolved_at' if present; otherwise swap to 'updated_at'
        $dateColumn = 'resolved_at';

        $closedAt = now();
        $closedRows = [];

        Complaint::query()
            ->with('departmentRelation:id,name')
            ->where('status', 'resolved')
            ->whereNotNull($dateColumn)
            ->where($dateColumn, '<=', $cutoff)
            ->chunkById(100, function ($complaints) use (&$closedRows, $closedAt, $dateColumn, $amount, $unit) {
                foreach ($complaints as $complaint) {
                    $previousStatus = $complaint->status;
                    $resolvedAtValue = $complaint->{$dateColumn};

                    $complaint->update([
                        'status'    => 'closed',
                        'closed_at' => $closedAt, // Remove if you do not have a closed_at column
                    ]);

                    Log::info('Auto-closed resolved complaint.', [
                        'reference_number' => $complaint->reference_number,
                        'department_id'    => $complaint->department_id,
                        'previous_status'  => $previousStatus,
                        'new_status'       => 'closed',
                        'resolved_at'      => optional($resolvedAtValue)->toDateTimeString() ?? (string) $resolvedAtValue,
                        'closed_at'        => $closedAt->toDateTimeString(),
                        'cutoff_amount'    => $amount,
                        'cutoff_unit'      => $unit,
                    ]);

                    $closedRows[] = [
                        $complaint->reference_number,
                        $complaint->departmentRelation?->name ?? 'Unassigned',
                        $complaint->subject,
                        Str::limit((string) $complaint->description, 80),
                        $complaint->resolution_notes,
                    ];
                }
            });

        $count = count($closedRows);

        if ($count > 0) {
            $this->table(
                ['Reference #', 'Department', 'Subject', 'Description', 'Resolution Notes'],
                $closedRows
            );
        }

        Log::info('Completed auto-closing resolved complaints.', [
            'cutoff_amount' => $amount,
            'cutoff_unit'   => $unit,
            'cutoff'        => $cutoff->toDateTimeString(),
            'closed_count'  => $count,
        ]);

        $this->info("Closed {$count} complaint(s) resolved at least {$amount} {$unit} ago.");

        return self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: string, 2: \Illuminate\Support\Carbon}
     */
    private function resolveCutoff(): array
    {
        if ($this->option('minutes') !== null && $this->option('minutes') !== '') {
            $minutes = max(0, (int) $this->option('minutes'));
            return [$minutes, 'minute(s)', now()->subMinutes($minutes)];
        }

        if ($this->option('hours') !== null && $this->option('hours') !== '') {
            $hours = max(0, (int) $this->option('hours'));
            return [$hours, 'hour(s)', now()->subHours($hours)];
        }

        $days = ($this->option('days') !== null && $this->option('days') !== '')
            ? max(0, (int) $this->option('days'))
            : 3;

        return [$days, 'day(s)', now()->subDays($days)];
    }
}
