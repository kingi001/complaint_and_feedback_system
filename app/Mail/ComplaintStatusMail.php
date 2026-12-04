<?php

namespace App\Mail;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ComplaintStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Complaint $complaint,
        public string $eventType = 'submitted', // 'submitted' | 'updated'
    ) {}

    public function envelope(): Envelope
    {
        $ref = $this->complaint->reference_number;
        $statusLabel = ucfirst(str_replace('_', ' ', $this->complaint->status));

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
                'statusLabel' => ucfirst(str_replace('_', ' ', $this->complaint->status)),
                'trackUrl'    => route('complaints.track', ['ref' => $this->complaint->reference_number]),
            ],
        );
    }
}