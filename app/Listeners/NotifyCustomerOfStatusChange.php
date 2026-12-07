<?php

namespace App\Listeners;

use App\Events\TicketStatusChanged;
use App\Jobs\ProcessNotificationJob;
use App\Models\User;
use App\Notifications\TicketStatusChangedNotification;
use Illuminate\Support\Collection;

/**
 * Status moves are watched by the customer and the assigned agent. The person
 * who made the change is not notified about their own action.
 */
class NotifyCustomerOfStatusChange
{
    public function handle(TicketStatusChanged $event): void
    {
        $ticket = $event->ticket;
        $notification = TicketStatusChangedNotification::for(
            $ticket,
            $event->from,
            $event->to,
            $event->actor,
        );

        $recipients = (new Collection([$ticket->requester, $ticket->agent]))
            ->filter(fn (?User $user) => $user !== null)
            ->unique(fn (User $user) => $user->getKey())
            ->reject(fn (User $user) => $user->getKey() === $event->actor->getKey());

        foreach ($recipients as $recipient) {
            ProcessNotificationJob::dispatch($recipient, $notification);
        }
    }
}
