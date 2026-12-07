<?php

namespace App\Support;

use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Events\TicketAssigned;
use App\Events\TicketCreated;
use App\Events\TicketReplied;
use App\Events\TicketStatusChanged;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketReply;
use App\Models\TicketStatusHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * The single place ticket state changes are written.
 *
 * Controllers and the Livewire components both call these methods, so the
 * status history, SLA recalculation, assignment log and audit trail stay
 * identical whichever entry point an agent uses.
 */
final class TicketWorkflow
{
    /**
     * @param  array{subject: string, description: string, category_id: int|string, priority: string}  $validated
     * @param  array<int, UploadedFile>  $files
     */
    public static function create(User $user, array $validated, array $files = []): Ticket
    {
        $category = Category::query()->findOrFail($validated['category_id']);
        $priority = TicketPriority::from($validated['priority']);
        $departmentId = $category->department_id ?? $user->department_id;

        $ticket = DB::transaction(function () use ($validated, $priority, $category, $departmentId, $user, $files): Ticket {
            $ticket = Ticket::query()->create([
                'subject' => $validated['subject'],
                'description' => $validated['description'],
                'user_id' => $user->id,
                'department_id' => $departmentId,
                'category_id' => $category->id,
                'status' => TicketStatus::Open,
                'priority' => $priority,
                'response_due_at' => SlaTracker::responseDeadline($priority, $departmentId),
                'due_at' => SlaTracker::resolutionDeadline($priority, $departmentId),
                'sla_status' => SlaStatus::Normal,
            ]);

            TicketStatusHistory::query()->create([
                'ticket_id' => $ticket->id,
                'changed_by' => $user->id,
                'from_status' => null,
                'to_status' => TicketStatus::Open,
                'note' => __('Ticket submitted.'),
            ]);

            foreach ($files as $file) {
                TicketAttachments::store($ticket, $file, $user);
            }

            return $ticket;
        });

        AuditLogger::record('ticket.created', $ticket, __(':name opened ticket :ref.', [
            'name' => $user->name,
            'ref' => $ticket->reference,
        ]), ['priority' => $priority->value, 'department_id' => $departmentId]);

        // Only once the ticket is committed do the listeners read it.
        TicketCreated::dispatch($ticket, $user);

        return $ticket;
    }

    /**
     * Add a public reply or an internal note to the conversation.
     *
     * A staff reply picks an open ticket up, a requester reply restarts a
     * pending one, and only a public staff reply counts as the first response.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public static function reply(
        Ticket $ticket,
        User $author,
        string $body,
        bool $internal = false,
        array $files = [],
    ): TicketReply {
        $canManage = $author->canManageTickets();

        // A requester can never mark their own message internal, whatever the
        // request says: the flag is decided here, not by the caller's input.
        $internal = $internal && $canManage;

        $reply = DB::transaction(function () use ($ticket, $author, $body, $internal, $files, $canManage): TicketReply {
            $reply = TicketReply::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $author->id,
                'body' => $body,
                'is_internal' => $internal,
            ]);

            foreach ($files as $file) {
                TicketAttachments::store($ticket, $file, $author, $reply->id);
            }

            $changes = ['last_reply_at' => now()];

            if ($canManage && ! $internal && $ticket->first_response_at === null) {
                $changes['first_response_at'] = now();
            }

            $previous = $ticket->status;

            if (($canManage && $previous === TicketStatus::Open) || (! $canManage && $previous === TicketStatus::Pending)) {
                $changes['status'] = TicketStatus::InProgress;

                TicketStatusHistory::query()->create([
                    'ticket_id' => $ticket->id,
                    'changed_by' => $author->id,
                    'from_status' => $previous,
                    'to_status' => TicketStatus::InProgress,
                    'note' => $canManage ? __('Reply from support.') : __('Requester replied.'),
                ]);
            }

            $ticket->forceFill($changes)->save();

            return $reply;
        });

        AuditLogger::record('ticket.replied', $ticket, $internal
            ? __(':name added an internal note to :ref.', ['name' => $author->name, 'ref' => $ticket->reference])
            : __(':name replied to :ref.', ['name' => $author->name, 'ref' => $ticket->reference]), [
                'reply_id' => $reply->id,
                'internal' => $internal,
                'attachments' => count($files),
            ]);

        TicketReplied::dispatch($ticket, $reply, $author);

        return $reply;
    }

    public static function changeStatus(Ticket $ticket, TicketStatus $next, ?string $note, User $user): string
    {
        $previous = $ticket->status;

        if ($next === $previous) {
            return __('Status is already :status.', ['status' => $next->label()]);
        }

        $ticket->forceFill([
            'status' => $next,
            'resolved_at' => $next === TicketStatus::Resolved ? now() : ($next->isFinal() ? $ticket->resolved_at : null),
            'closed_at' => $next === TicketStatus::Closed ? now() : null,
        ])->save();

        TicketStatusHistory::query()->create([
            'ticket_id' => $ticket->id,
            'changed_by' => $user->id,
            'from_status' => $previous,
            'to_status' => $next,
            'note' => $note,
        ]);

        AuditLogger::record('ticket.status', $ticket, __(':name moved :ref to :status.', [
            'name' => $user->name,
            'ref' => $ticket->reference,
            'status' => $next->label(),
        ]), ['from' => $previous->value, 'to' => $next->value]);

        TicketStatusChanged::dispatch($ticket, $previous, $next, $user);

        return __('Status updated to :status.', ['status' => $next->label()]);
    }

    public static function changePriority(Ticket $ticket, TicketPriority $next, User $user): string
    {
        $previous = $ticket->priority;

        if ($next === $previous) {
            return __('Priority is already :priority.', ['priority' => $next->label()]);
        }

        // A new priority restarts both clocks, because the promise changed.
        $ticket->forceFill([
            'priority' => $next,
            'response_due_at' => $ticket->isFinal()
                ? $ticket->response_due_at
                : SlaTracker::responseDeadline($next, $ticket->department_id),
            'due_at' => $ticket->isFinal()
                ? $ticket->due_at
                : SlaTracker::resolutionDeadline($next, $ticket->department_id),
            'sla_status' => $ticket->isFinal() ? $ticket->sla_status : SlaStatus::Normal,
        ])->save();

        AuditLogger::record('ticket.priority', $ticket, __(':name changed :ref priority from :from to :to.', [
            'name' => $user->name,
            'ref' => $ticket->reference,
            'from' => $previous->label(),
            'to' => $next->label(),
        ]), ['from' => $previous->value, 'to' => $next->value]);

        return __('Priority updated to :priority.', ['priority' => $next->label()]);
    }

    public static function assign(Ticket $ticket, ?User $agent, ?string $note, User $actor): string
    {
        $ticket->forceFill(['assigned_to' => $agent?->id])->save();

        TicketAssignment::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent?->id,
            'assigned_by' => $actor->id,
            'note' => $note,
        ]);

        AuditLogger::record('ticket.assigned', $ticket, $agent
            ? __(':name assigned :ref to :agent.', ['name' => $actor->name, 'ref' => $ticket->reference, 'agent' => $agent->name])
            : __(':name unassigned :ref.', ['name' => $actor->name, 'ref' => $ticket->reference]));

        TicketAssigned::dispatch($ticket, $agent, $actor);

        return $agent
            ? __('Ticket assigned to :agent.', ['agent' => $agent->name])
            : __('Ticket is now unassigned.');
    }

    public static function changeDepartment(Ticket $ticket, ?int $departmentId, User $actor): string
    {
        if ($ticket->department_id === $departmentId) {
            return __('Ticket is already routed to that department.');
        }

        $previous = $ticket->department?->name;

        // The destination department's SLA rules decide the new deadlines.
        $ticket->forceFill([
            'department_id' => $departmentId,
            'response_due_at' => $ticket->isFinal()
                ? $ticket->response_due_at
                : SlaTracker::responseDeadline($ticket->priority, $departmentId),
            'due_at' => $ticket->isFinal()
                ? $ticket->due_at
                : SlaTracker::resolutionDeadline($ticket->priority, $departmentId),
            'sla_status' => $ticket->isFinal() ? $ticket->sla_status : SlaStatus::Normal,
        ])->save();

        $ticket->load('department');

        AuditLogger::record('ticket.department', $ticket, __(':name routed :ref to :department.', [
            'name' => $actor->name,
            'ref' => $ticket->reference,
            'department' => $ticket->department?->name ?? __('no department'),
        ]), ['from' => $previous, 'to' => $ticket->department?->name]);

        return __('Ticket routed to :department.', [
            'department' => $ticket->department?->name ?? __('no department'),
        ]);
    }
}
