<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};
use Illuminate\Queue\SerializesModels;

use App\Models\Feedback;

class FeedbackSubmittedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public int $timeout = 30;
    
    public function __construct(
        public Feedback $feedback,
    ) {
        $this->onQueue('emails');
    }

    public function envelope(): Envelope
    {
        $reference = $this->feedback->reference_number ?? ('FB-' . $this->feedback->id);

        return new Envelope(
            subject: "Thank You for Your Feedback ({$reference}) — Bandari Maritime Academy",
        );
    }

    public function content(): Content
    {
        $departmentName = $this->feedback->departmentRelation?->name
            ?? (is_string($this->feedback->department) && filled($this->feedback->department)
                ? $this->feedback->department
                : 'General / Unassigned');

        return new Content(
            view: 'emails.feedback-submitted',
            with: [
                'feedback'   => $this->feedback,
                'department' => $departmentName,
            ],
        );
    }
}
