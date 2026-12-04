<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification;

/**
 * Database notification with ticket awareness.
 *
 * The table is Laravel's standard notifications schema; ticket_id (when
 * present) lives in the JSON data payload.
 */
class Notification extends DatabaseNotification
{
    public function ticketId(): ?int
    {
        $id = $this->data['ticket_id'] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }

    public function ticket(): ?Ticket
    {
        $id = $this->ticketId();

        return $id === null ? null : Ticket::find($id);
    }
}
