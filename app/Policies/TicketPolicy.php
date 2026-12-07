<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;

/**
 * Authorization for a single ticket.
 *
 * Visibility is deliberately narrower than "staff see everything": an agent
 * works their own tickets and the unassigned queue, never a colleague's.
 */
class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            Permission::ViewAllTickets,
            Permission::ViewAssignedTickets,
            Permission::ViewOwnTickets,
        ]);
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->hasPermission(Permission::ViewAllTickets)) {
            return true;
        }

        if ($user->hasPermission(Permission::ViewAssignedTickets)
            && ($ticket->assigned_to === null || $ticket->assigned_to === $user->getKey())) {
            return true;
        }

        return $user->hasPermission(Permission::ViewOwnTickets)
            && $ticket->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::CreateTickets);
    }

    public function reply(User $user, Ticket $ticket): bool
    {
        if ($user->hasPermission(Permission::ReplyToTickets) && $this->view($user, $ticket)) {
            return true;
        }

        return $user->hasPermission(Permission::ReplyToOwnTickets)
            && $ticket->user_id === $user->getKey();
    }

    public function addInternalNote(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::ReplyToTickets)
            && $user->hasPermission(Permission::AddInternalNotes)
            && $this->view($user, $ticket);
    }

    public function updateStatus(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::ChangeTicketStatus) && $this->view($user, $ticket);
    }

    public function updatePriority(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::UpdateTicketPriority) && $this->view($user, $ticket);
    }

    public function updateDepartment(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::AssignTickets) && $this->view($user, $ticket);
    }

    public function updateTags(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::UpdateTicketTags) && $this->view($user, $ticket);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::AssignTickets) && $this->view($user, $ticket);
    }

    public function close(User $user, Ticket $ticket): bool
    {
        return $this->resolve($user, $ticket);
    }

    public function reopen(User $user, Ticket $ticket): bool
    {
        return $this->resolve($user, $ticket);
    }

    public function downloadAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    /**
     * An attachment is only readable with the ticket, and an attachment on an
     * internal note stays internal even when the ticket itself is visible.
     */
    public function viewAttachment(User $user, Ticket $ticket, TicketAttachment $attachment): bool
    {
        if ((int) $attachment->ticket_id !== (int) $ticket->getKey() || ! $this->downloadAttachment($user, $ticket)) {
            return false;
        }

        if ($attachment->reply?->is_internal === true) {
            return $this->addInternalNote($user, $ticket);
        }

        return true;
    }

    /**
     * The uploader can take a file back, and staff can clean up the thread,
     * but a settled ticket keeps its evidence.
     */
    public function deleteAttachment(User $user, Ticket $ticket, TicketAttachment $attachment): bool
    {
        if ($ticket->isFinal() || ! $this->viewAttachment($user, $ticket, $attachment)) {
            return false;
        }

        return (int) $attachment->uploaded_by === (int) $user->getKey()
            || $this->addInternalNote($user, $ticket);
    }

    /**
     * Requesters settle their own tickets; staff settle any ticket they can see.
     */
    private function resolve(User $user, Ticket $ticket): bool
    {
        if ($user->hasPermission(Permission::ReplyToOwnTickets) && $ticket->user_id === $user->getKey()) {
            return true;
        }

        return $user->hasPermission(Permission::ChangeTicketStatus) && $this->view($user, $ticket);
    }
}
