<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class WorkflowEmployeeNotification extends Mailable implements ShouldBeEncrypted
{
    use Queueable;

    public function __construct(public readonly string $workflowMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'HRMS notification');
    }

    public function content(): Content
    {
        return new Content(text: 'backend.emails.workflowNotification');
    }
}
