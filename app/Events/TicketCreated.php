<?php

namespace App\Events;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A requester has opened a new ticket.
 *
 * Plain domain events: the workflow dispatches them only after the database
 * transaction has been committed, so a listener can never read a ticket that
 * does not exist yet.
 */
final class TicketCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public User $actor,
    ) {}
}
