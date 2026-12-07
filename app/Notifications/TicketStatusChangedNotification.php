<?php

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

/**
 * Tells the people watching a ticket that it moved.
 */
final class TicketStatusChangedNotification extends TicketNotification
{
    public static function for(Ticket $ticket, TicketStatus $from, TicketStatus $to, User $actor): self
    {
        return new self(
            ticketId: (int) $ticket->getKey(),
            reference: $ticket->reference,
            subject: $ticket->subject,
            message: __(':ref moved from :from to :to (:name).', [
                'ref' => $ticket->reference,
                'from' => $from->label(),
                'to' => $to->label(),
                'name' => $actor->name,
            ]),
        );
    }

    protected function mailSubject(): string
    {
        return __('Ticket :ref changed status', ['ref' => $this->reference]);
    }
}
