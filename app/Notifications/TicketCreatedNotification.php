<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;

/**
 * Tells the desk that a new request is waiting for triage.
 */
final class TicketCreatedNotification extends TicketNotification
{
    public static function for(Ticket $ticket, User $actor): self
    {
        return new self(
            ticketId: (int) $ticket->getKey(),
            reference: $ticket->reference,
            subject: $ticket->subject,
            message: __(':name opened :ref: :subject', [
                'name' => $actor->name,
                'ref' => $ticket->reference,
                'subject' => $ticket->subject,
            ]),
        );
    }

    protected function mailSubject(): string
    {
        return __('New ticket :ref', ['ref' => $this->reference]);
    }
}
