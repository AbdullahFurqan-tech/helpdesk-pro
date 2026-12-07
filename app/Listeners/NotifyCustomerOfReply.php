<?php

namespace App\Listeners;

use App\Events\TicketReplied;
use App\Jobs\ProcessNotificationJob;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketRepliedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Keeps the other side of a public conversation informed.
 *
 * A staff reply notifies the customer; a customer reply notifies the assigned
 * agent, or the administrators when the ticket is still sitting in the queue.
 * Internal notes never notify anyone outside the desk.
 */
class NotifyCustomerOfReply
{
    public function handle(TicketReplied $event): void
    {
        if ($event->reply->is_internal) {
            return;
        }

        $ticket = $event->ticket;
        $author = $event->author;
        $notification = TicketRepliedNotification::for($ticket, $author);

        $customer = $ticket->requester;

        if ($customer !== null && $customer->getKey() !== $author->getKey()) {
            ProcessNotificationJob::dispatch($customer, $notification);

            return;
        }

        foreach ($this->deskFor($ticket, $author) as $recipient) {
            ProcessNotificationJob::dispatch($recipient, $notification);
        }
    }

    /**
     * @return Collection<int, User>
     */
    private function deskFor(Ticket $ticket, User $author): Collection
    {
        $agent = $ticket->agent;

        if ($agent !== null && $agent->getKey() !== $author->getKey()) {
            return new Collection([$agent]);
        }

        return User::query()
            ->where('is_active', true)
            ->whereKeyNot($author->getKey())
            ->whereHas('role', fn (Builder $role) => $role->where('name', Role::ADMIN))
            ->get();
    }
}
