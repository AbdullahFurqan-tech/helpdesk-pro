<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;

/**
 * Tells the other side of the conversation that a public reply arrived.
 *
 * Internal notes are filtered out by the listener, never by this class.
 */
final class TicketRepliedNotification extends TicketNotification
{
    public static function for(Ticket $ticket, User $author): self
    {
        return new self(
            ticketId: (int) $ticket->getKey(),
            reference: $ticket->reference,
            subject: $ticket->subject,
            message: __(':name replied on :ref.', [
                'name' => $author->name,
                'ref' => $ticket->reference,
            ]),
        );
    }

    protected function mailSubject(): string
    {
        return __('New reply on :ref', ['ref' => $this->reference]);
    }
}
