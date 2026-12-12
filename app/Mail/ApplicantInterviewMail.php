<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicantInterviewMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $candidateName,
        public string $jobTitle,
        public string $companyName,
        public string $recruiterName,
        public string $recruiterEmail,
        public string $scheduledAt,
        public string $interviewType,
        public ?string $meetingLink,
        public ?string $location,
        public ?string $notes,
        public string $change = 'scheduled',
    ) {
    }

    public function envelope(): Envelope
    {
        $subjectAction = match ($this->change) {
            'rescheduled' => 'Interview rescheduled',
            'cancelled' => 'Interview cancelled',
            default => 'Interview scheduled',
        };

        return new Envelope(
            subject: "{$subjectAction}: {$this->jobTitle} at {$this->companyName}",
            replyTo: [$this->recruiterEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.applicant-interview',
            with: [
                'candidateName' => $this->candidateName,
                'jobTitle' => $this->jobTitle,
                'companyName' => $this->companyName,
                'recruiterName' => $this->recruiterName,
                'scheduledAt' => $this->scheduledAt,
                'interviewType' => $this->interviewType,
                'meetingLink' => $this->meetingLink,
                'location' => $this->location,
                'notes' => $this->notes,
                'change' => $this->change,
            ],
        );
    }
}
