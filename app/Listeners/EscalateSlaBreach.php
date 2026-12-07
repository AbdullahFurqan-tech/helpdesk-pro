<?php

namespace App\Listeners;

use App\Events\SlaBreached;
use App\Jobs\ProcessNotificationJob;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SlaBreachedNotification;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;

/**
 * Automatic escalation for a missed deadline.
 *
 * The ticket moves one priority step up (urgent stays urgent), the escalation
 * is stamped on the row so it never happens twice, the change is audited, and
 * the administrators plus the assigned agent are told.
 *
 * The deadline itself is deliberately not extended: the promise was already
 * missed, so raising the priority only raises the attention it gets.
 */
class EscalateSlaBreach
{
    public function handle(SlaBreached $event): void
    {
        $ticket = $event->ticket->fresh();

        if ($ticket === null || $ticket->escalated_at !== null || $ticket->status->isFinal()) {
            return;
        }

        $previous = $ticket->priority;
        $escalated = $previous->escalate();

        $ticket->forceFill([
            'priority' => $escalated,
            'escalated_at' => now(),
        ])->save();

        AuditLogger::record('ticket.escalated', $ticket, __('SLA breached on :ref — escalated from :from to :to.', [
            'ref' => $ticket->reference,
            'from' => $previous->label(),
            'to' => $escalated->label(),
        ]), [
            'from' => $previous->value,
            'to' => $escalated->value,
            'response_due_at' => $ticket->response_due_at?->toIso8601String(),
            'resolution_due_at' => $ticket->due_at?->toIso8601String(),
        ]);

        $notification = SlaBreachedNotification::for($ticket, $previous, $escalated);

        $recipients = User::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($ticket): void {
                $query->whereHas('role', fn (Builder $role) => $role->where('name', Role::ADMIN));

                if ($ticket->assigned_to !== null) {
                    $query->orWhereKey($ticket->assigned_to);
                }
            })
            ->get();

        foreach ($recipients as $recipient) {
            ProcessNotificationJob::dispatch($recipient, $notification);
        }
    }
}
