<?php

namespace App\Notifications;

use App\Enums\TicketPriority;
use App\Models\Ticket;

/**
 * Tells management and the assigned agent that a deadline was missed.
 */
final class SlaBreachedNotification extends TicketNotification
{
    public static function for(Ticket $ticket, TicketPriority $from, TicketPriority $to): self
    {
        return new self(
            ticketId: (int) $ticket->getKey(),
            reference: $ticket->reference,
            subject: $ticket->subject,
            message: $from === $to
                ? __('SLA breached on :ref. It was already :priority.', [
                    'ref' => $ticket->reference,
                    'priority' => $to->label(),
                ])
                : __('SLA breached on :ref — priority escalated from :from to :to.', [
                    'ref' => $ticket->reference,
                    'from' => $from->label(),
                    'to' => $to->label(),
                ]),
        );
    }

    protected function mailSubject(): string
    {
        return __('SLA breached on ticket :ref', ['ref' => $this->reference]);
    }
}
