<?php

namespace App\Events;

use App\Models\Ticket;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A ticket ran out of time on its response or resolution clock.
 *
 * Raised by the scheduled SLA check, which only fires it once per ticket.
 */
final class SlaBreached
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Ticket $ticket,
    ) {}
}
