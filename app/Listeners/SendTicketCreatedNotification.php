<?php

namespace App\Listeners;

use App\Events\TicketCreated;
use App\Jobs\ProcessNotificationJob;
use App\Jobs\SendEmailJob;
use App\Mail\TicketReceiptMail;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketCreatedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Announces a new ticket: the desk is queued a notification, and the requester
 * gets a receipt email.
 *
 * Both are jobs, so neither the notification fan-out nor the mail server can
 * slow down (or break) the request that created the ticket.
 */
class SendTicketCreatedNotification
{
    public function handle(TicketCreated $event): void
    {
        $ticket = $event->ticket;

        $staff = $this->staffFor($ticket);
        $notification = TicketCreatedNotification::for($ticket, $event->actor);

        foreach ($staff as $recipient) {
            ProcessNotificationJob::dispatch($recipient, $notification);
        }

        $customer = $ticket->requester;

        if ($customer !== null) {
            SendEmailJob::dispatch($customer, new TicketReceiptMail(
                reference: $ticket->reference,
                ticketSubject: $ticket->subject,
                requesterName: $customer->name,
                ticketUrl: route('tickets.show', $ticket->getKey()),
            ));
        }
    }

    /**
     * Administrators see the whole desk; agents are told about their own
     * department's queue only. The requester is never notified about their own
     * new ticket.
     *
     * @return Collection<int, User>
     */
    private function staffFor(Ticket $ticket): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereKeyNot($ticket->user_id)
            ->where(function (Builder $query) use ($ticket): void {
                $query
                    ->whereHas('role', fn (Builder $role) => $role->where('name', Role::ADMIN))
                    ->orWhere(function (Builder $query) use ($ticket): void {
                        $query
                            ->whereHas('role', fn (Builder $role) => $role->where('name', Role::AGENT))
                            ->where('department_id', $ticket->department_id);
                    });
            })
            ->get();
    }
}
