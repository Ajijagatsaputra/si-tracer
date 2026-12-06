<?php

namespace App\Mail;

use App\Models\StudentRiskAssessment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AcademicRiskNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public StudentRiskAssessment $assessment,
        public string $customNote,
        public string $customSubject,
        public string $portalUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->customSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.academic-risk-notification',
        );
    }
}
