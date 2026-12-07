<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The "we have your request" receipt a requester receives once.
 *
 * Only scalars are held, so the mailable serialises cleanly inside SendEmailJob.
 */
class TicketReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $reference,
        public string $ticketSubject,
        public string $requesterName,
        public string $ticketUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('We received your request :ref', ['ref' => $this->reference]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.ticket-receipt');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
