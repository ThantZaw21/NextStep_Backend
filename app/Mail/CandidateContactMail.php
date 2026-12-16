<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CandidateContactMail extends Mailable
{
    public function __construct(
        public string $candidateName,
        public string $recruiterName,
        public string $companyName,
        public string $companyEmail,
    ) {
    }

    /**
     * Define the email subject.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "A Career Opportunity – {$this->companyName}",
            replyTo: [new Address($this->companyEmail, $this->companyName)],
        );
    }

    /**
     * Define the Markdown email template and its data.
     */

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.candidate-contact',
            with: [
                'candidateName' => $this->candidateName,
                'recruiterName' => $this->recruiterName,
                'companyName' => $this->companyName,
                'companyEmail' => $this->companyEmail,
            ],
        );
    }

}
