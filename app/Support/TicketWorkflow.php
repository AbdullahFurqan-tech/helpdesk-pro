<?php

namespace App\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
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
                'due_at' => now()->addHours(TicketMeta::resolutionHours($priority, $departmentId)),
            ]);

            TicketStatusHistory::query()->create([
                'ticket_id' => $ticket->id,
                'changed_by' => $user->id,
                'from_status' => null,
                'to_status' => TicketStatus::Open,
                'note' => __('Ticket submitted.'),
            ]);

            foreach ($files as $file) {
                self::storeAttachment($ticket, $file, $user, null);
            }

            return $ticket;
        });

        AuditLogger::record('ticket.created', $ticket, __(':name opened ticket :ref.', [
            'name' => $user->name,
            'ref' => $ticket->reference,
        ]), ['priority' => $priority->value, 'department_id' => $departmentId]);

        return $ticket;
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

        return __('Status updated to :status.', ['status' => $next->label()]);
    }

    public static function changePriority(Ticket $ticket, TicketPriority $next, User $user): string
    {
        $previous = $ticket->priority;

        if ($next === $previous) {
            return __('Priority is already :priority.', ['priority' => $next->label()]);
        }

        $ticket->forceFill([
            'priority' => $next,
            'due_at' => $ticket->isFinal()
                ? $ticket->due_at
                : now()->addHours(TicketMeta::resolutionHours($next, $ticket->department_id)),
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

        $ticket->forceFill([
            'department_id' => $departmentId,
            'due_at' => $ticket->isFinal()
                ? $ticket->due_at
                : now()->addHours(TicketMeta::resolutionHours($ticket->priority, $departmentId)),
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

    private static function storeAttachment(Ticket $ticket, UploadedFile $file, User $user, ?int $replyId): void
    {
        TicketAttachment::query()->create([
            'ticket_id' => $ticket->id,
            'ticket_reply_id' => $replyId,
            'uploaded_by' => $user->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $file->store('attachments/'.$ticket->id, 'public'),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }
}
