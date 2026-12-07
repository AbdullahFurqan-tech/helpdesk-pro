<?php

namespace App\Listeners;

use App\Events\TicketAssigned;
use App\Jobs\ProcessNotificationJob;
use App\Notifications\TicketAssignedNotification;

/**
 * Tells the agent a ticket landed on their desk. Unassigning and assigning
 * yourself are both silent.
 */
class NotifyAssignedAgent
{
    public function handle(TicketAssigned $event): void
    {
        $agent = $event->agent;

        if ($agent === null || $agent->getKey() === $event->actor->getKey()) {
            return;
        }

        ProcessNotificationJob::dispatch(
            $agent,
            TicketAssignedNotification::for($event->ticket, $agent, $event->actor),
        );
    }
}
