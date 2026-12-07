<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;

/**
 * Tells an agent the desk handed them a ticket.
 */
final class TicketAssignedNotification extends TicketNotification
{
    public static function for(Ticket $ticket, User $agent, User $actor): self
    {
        return new self(
            ticketId: (int) $ticket->getKey(),
            reference: $ticket->reference,
            subject: $ticket->subject,
            message: __(':name assigned :ref to you.', [
                'name' => $actor->name,
                'ref' => $ticket->reference,
            ]),
        );
    }

    protected function mailSubject(): string
    {
        return __('Ticket :ref is assigned to you', ['ref' => $this->reference]);
    }
}
