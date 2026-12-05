<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};
use Illuminate\Queue\SerializesModels;

use App\Models\Feedback;

class FeedbackSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Feedback $feedback,
    ) {}

    public function envelope(): Envelope
    {
        $reference = $this->feedback->reference_number ?? ('FB-' . $this->feedback->id);

        return new Envelope(
            subject: "Thank You for Your Feedback ({$reference}) — Bandari Maritime Academy",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.feedback-submitted',
            with: [
                'feedback'   => $this->feedback,
                'department' => $this->feedback->department?->name ?? $this->feedback->department ?? 'General / Unassigned',
            ],
        );
    }
}