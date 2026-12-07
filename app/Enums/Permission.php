<?php

namespace App\Enums;

use App\Models\Role;

/**
 * Every ability in the helpdesk.
 *
 * Permissions are the single source of truth for authorization: gates, policies,
 * middleware, the role management screen and the tests all read from here.
 */
enum Permission: string
{
    // People
    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';

    // Catalogue and desk configuration
    case ManageDepartments = 'departments.manage';
    case ManageCategories = 'categories.manage';
    case ManageSettings = 'settings.manage';

    // Reporting
    case ViewReports = 'reports.view';

    // Tickets
    case ViewAllTickets = 'tickets.view-all';
    case ViewAssignedTickets = 'tickets.view-assigned';
    case CreateTickets = 'tickets.create';
    case ViewOwnTickets = 'tickets.view-own';
    case ReplyToTickets = 'tickets.reply';
    case ReplyToOwnTickets = 'tickets.reply-own';
    case ChangeTicketStatus = 'tickets.change-status';
    case UpdateTicketPriority = 'tickets.update-priority';
    case UpdateTicketTags = 'tickets.update-tags';
    case AssignTickets = 'tickets.assign';
    case AddInternalNotes = 'tickets.internal-notes';

    public function label(): string
    {
        return match ($this) {
            self::ManageUsers => __('Manage users'),
            self::ManageRoles => __('Manage roles & permissions'),
            self::ManageDepartments => __('Manage departments'),
            self::ManageCategories => __('Manage categories'),
            self::ManageSettings => __('Manage desk settings'),
            self::ViewReports => __('View reports & audit log'),
            self::ViewAllTickets => __('View all tickets'),
            self::ViewAssignedTickets => __('View assigned tickets'),
            self::CreateTickets => __('Create tickets'),
            self::ViewOwnTickets => __('View own tickets'),
            self::ReplyToTickets => __('Reply to tickets'),
            self::ReplyToOwnTickets => __('Reply to own tickets'),
            self::ChangeTicketStatus => __('Change ticket status'),
            self::UpdateTicketPriority => __('Change ticket priority'),
            self::UpdateTicketTags => __('Manage ticket tags'),
            self::AssignTickets => __('Assign tickets'),
            self::AddInternalNotes => __('Add internal notes'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ManageUsers => __('Create accounts, change roles and deactivate people.'),
            self::ManageRoles => __('Decide what each role is allowed to do.'),
            self::ManageDepartments => __('Create, rename and retire support departments.'),
            self::ManageCategories => __('Classify requests inside each department.'),
            self::ManageSettings => __('Priorities, statuses, SLA rules and tags.'),
            self::ViewReports => __('Analytics, SLA compliance and the audit trail.'),
            self::ViewAllTickets => __('Read every ticket on the desk, whoever owns it.'),
            self::ViewAssignedTickets => __('Work tickets assigned to me and the unassigned queue.'),
            self::CreateTickets => __('Open a new request.'),
            self::ViewOwnTickets => __('Follow the tickets I opened.'),
            self::ReplyToTickets => __('Answer any ticket I can see, and add internal notes.'),
            self::ReplyToOwnTickets => __('Answer the tickets I opened.'),
            self::ChangeTicketStatus => __('Move a ticket between open, in progress, resolved and closed.'),
            self::UpdateTicketPriority => __('Re-prioritise a ticket and recalculate its SLA due date.'),
            self::UpdateTicketTags => __('Label tickets for reporting and filtering.'),
            self::AssignTickets => __('Route a ticket to an agent, or back to the queue.'),
            self::AddInternalNotes => __('Write notes for the team that requesters never see.'),
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::ManageUsers, self::ManageRoles => __('People'),
            self::ManageDepartments, self::ManageCategories, self::ManageSettings => __('Desk configuration'),
            self::ViewReports => __('Reporting'),
            default => __('Tickets'),
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $permission) => $permission->value, self::cases());
    }

    /**
     * Permissions keyed by their display group, in declaration order.
     *
     * @return array<string, list<self>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::cases() as $permission) {
            $groups[$permission->group()][] = $permission;
        }

        return $groups;
    }

    /**
     * The permissions a role starts with. Administrators are always allowed
     * everything and do not depend on this matrix.
     *
     * @return list<self>
     */
    public static function defaultsForRole(string $role): array
    {
        return match ($role) {
            Role::ADMIN => self::cases(),

            // Agents work the queue: their own tickets plus the unassigned ones
            // waiting to be picked up. They cannot read another agent's work,
            // assign tickets or touch the desk configuration.
            Role::AGENT => [
                self::ViewAssignedTickets,
                self::CreateTickets,
                self::ReplyToTickets,
                self::ChangeTicketStatus,
                self::UpdateTicketPriority,
                self::UpdateTicketTags,
                self::AddInternalNotes,
            ],

            Role::REQUESTER => [
                self::CreateTickets,
                self::ViewOwnTickets,
                self::ReplyToOwnTickets,
            ],

            default => [],
        };
    }
}
