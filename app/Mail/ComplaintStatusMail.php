<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

use App\Models\Complaint;

class ComplaintStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Number of attempts before marking the job as failed.
     */
    public int $tries = 3;

    /**
     * Seconds to wait before retrying a failed mail attempt.
     *
     * @var array<int, int>
     */
    public array $backoff = [15, 60, 180];

    /**
     * Max seconds allowed per attempt.
     */
    public int $timeout = 30;

    public function __construct(
        public Complaint $complaint,
        public string $eventType = 'submitted', // 'submitted' | 'updated'
    ) 
    {
        $this->onQueue('emails');
    }

    /**
     * Skip sending if the complaint no longer exists when the worker processes the job.
     */
    public function shouldSend(): bool
    {
        return $this->complaint->exists;
    }

    public function envelope(): Envelope
    {
        $ref = $this->complaint->reference_number;
        $statusLabel = $this->formatStatus($this->complaint->status);

        $subject = $this->eventType === 'submitted'
            ? "Complaint Received — {$ref} | Bandari Maritime Academy"
            : "Complaint Update ({$statusLabel}) — {$ref} | Bandari Maritime Academy";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.complaints.status',
            with: [
                'complaint'   => $this->complaint,
                'eventType'   => $this->eventType,
                'statusLabel' => $this->formatStatus($this->complaint->status),
                'trackUrl'    => route('complaints.track', ['ref' => $this->complaint->reference_number]),
            ],
        );
    }

    /**
     * Handle permanent failure after all retry attempts are exhausted.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('Failed to send queued ComplaintStatusMail', [
            'complaint_id'   => $this->complaint->id ?? null,
            'reference'      => $this->complaint->reference_number ?? null,
            'event_type'     => $this->eventType,
            'error_message'  => $exception->getMessage(),
        ]);
    }

    private function formatStatus(?string $status): string
    {
        return ucfirst(str_replace('_', ' ', (string) $status));
    }
}