<?php

namespace App\Events;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Someone added to the conversation: a public reply or an internal note.
 *
 * The reply carries its own is_internal flag, so a listener can decide who may
 * know about it without re-reading the request.
 */
final class TicketReplied
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public TicketReply $reply,
        public User $author,
    ) {}
}
