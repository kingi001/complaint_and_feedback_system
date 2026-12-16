<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};
use Illuminate\Queue\SerializesModels;

use App\Models\{Complaint, Department};

class DepartmentComplaintAssignedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public Complaint $complaint,
        public Department $department
    ) {
        $this->onConnection('redis');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[New Complaint] {$this->complaint->reference_number} – {$this->department->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.department.complaint-assigned',
            with: [
                'complaint'   => $this->complaint,
                'department'  => $this->department,
                'reviewUrl'   => route('admin.complaints', $this->complaint),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}