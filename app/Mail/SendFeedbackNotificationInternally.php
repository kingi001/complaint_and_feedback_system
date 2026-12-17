<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Attachment, Content, Envelope};
use Illuminate\Queue\SerializesModels;

use App\Models\{Department, Feedback};

class SendFeedbackNotificationInternally extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [50, 60, 180];

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Feedback $feedback,
        public Department $department,
    ) 
    {
        $this->onQueue('emails');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[New Feedback] {$this->feedback->reference_number} – {$this->department->name}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.department.feedback-assigned',
            with: [
                'feedback'      => $this->feedback,
                'department'    => $this->department,
                'reviewUrl'     => route('admin.feedback',$this->feedback),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
