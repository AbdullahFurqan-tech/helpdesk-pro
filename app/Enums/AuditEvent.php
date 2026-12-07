<?php

namespace App\Enums;

enum AuditEvent: string
{
    // Tickets
    case TicketCreated = 'ticket.created';
    case TicketReplied = 'ticket.replied';
    case TicketStatus = 'ticket.status';
    case TicketPriority = 'ticket.priority';
    case TicketAssigned = 'ticket.assigned';
    case TicketDepartment = 'ticket.department';
    case TicketEscalated = 'ticket.escalated';
    case TicketTags = 'ticket.tags';
    case TicketClosed = 'ticket.closed';
    case TicketReopened = 'ticket.reopened';

    // People
    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';

    // Catalogue
    case TagCreated = 'tag.created';
    case TagDeleted = 'tag.deleted';

    // Desk configuration
    case StatusUpdated = 'status.updated';
    case SlaCreated = 'sla.created';
    case SlaUpdated = 'sla.updated';
    case SlaDeleted = 'sla.deleted';
    case RoleUpdated = 'role.updated';
    case PriorityUpdated = 'priority.updated';
    case DepartmentCreated = 'department.created';
    case DepartmentUpdated = 'department.updated';
    case DepartmentDeleted = 'department.deleted';
    case CategoryCreated = 'category.created';
    case CategoryUpdated = 'category.updated';
    case CategoryDeleted = 'category.deleted';

    public function label(): string
    {
        return match ($this) {
            self::TicketCreated => __('Ticket opened'),
            self::TicketReplied => __('Ticket replied'),
            self::TicketStatus => __('Status changed'),
            self::TicketPriority => __('Priority changed'),
            self::TicketAssigned => __('Assigned'),
            self::TicketDepartment => __('Routed'),
            self::TicketEscalated => __('Escalated'),
            self::TicketTags => __('Tags updated'),
            self::TicketClosed => __('Closed'),
            self::TicketReopened => __('Reopened'),
            self::UserCreated => __('User created'),
            self::UserUpdated => __('User updated'),
            self::TagCreated => __('Tag created'),
            self::TagDeleted => __('Tag deleted'),
            self::StatusUpdated => __('Status updated'),
            self::SlaCreated => __('SLA rule created'),
            self::SlaUpdated => __('SLA rule updated'),
            self::SlaDeleted => __('SLA rule deleted'),
            self::RoleUpdated => __('Role permissions changed'),
            self::PriorityUpdated => __('Priority targets updated'),
            self::DepartmentCreated => __('Department created'),
            self::DepartmentUpdated => __('Department updated'),
            self::DepartmentDeleted => __('Department deleted'),
            self::CategoryCreated => __('Category created'),
            self::CategoryUpdated => __('Category updated'),
            self::CategoryDeleted => __('Category deleted'),
        };
    }

    public static function for(string $raw): self
    {
        return match ($raw) {
            'ticket.created', 'ticket.replied', 'ticket.status', 'ticket.priority',
            'ticket.assigned', 'ticket.department', 'ticket.escalated', 'ticket.tags',
            'ticket.closed', 'ticket.reopened' => match (true) {
                $raw === 'ticket.created' => self::TicketCreated,
                $raw === 'ticket.replied' => self::TicketReplied,
                $raw === 'ticket.status' => self::TicketStatus,
                $raw === 'ticket.priority' => self::TicketPriority,
                $raw === 'ticket.assigned' => self::TicketAssigned,
                $raw === 'ticket.department' => self::TicketDepartment,
                $raw === 'ticket.escalated' => self::TicketEscalated,
                $raw === 'ticket.tags' => self::TicketTags,
                $raw === 'ticket.closed' => self::TicketClosed,
                $raw === 'ticket.reopened' => self::TicketReopened,
            },
            'user.created', 'user.updated' => match ($raw) {
                'user.created' => self::UserCreated,
                'user.updated' => self::UserUpdated,
            },
            'tag.created', 'tag.deleted' => match ($raw) {
                'tag.created' => self::TagCreated,
                'tag.deleted' => self::TagDeleted,
            },
            'status.updated' => self::StatusUpdated,
            'sla.created', 'sla.updated', 'sla.deleted' => match ($raw) {
                'sla.created' => self::SlaCreated,
                'sla.updated' => self::SlaUpdated,
                'sla.deleted' => self::SlaDeleted,
            },
            'role.updated' => self::RoleUpdated,
            'priority.updated' => self::PriorityUpdated,
            'department.created', 'department.updated', 'department.deleted' => match ($raw) {
                'department.created' => self::DepartmentCreated,
                'department.updated' => self::DepartmentUpdated,
                'department.deleted' => self::DepartmentDeleted,
            },
            'category.created', 'category.updated', 'category.deleted' => match ($raw) {
                'category.created' => self::CategoryCreated,
                'category.updated' => self::CategoryUpdated,
                'category.deleted' => self::CategoryDeleted,
            },
            default => throw new \InvalidArgumentException("Unknown audit event: {$raw}"),
        };
    }
}
