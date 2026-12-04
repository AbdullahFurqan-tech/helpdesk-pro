<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Pending => 'Pending',
            self::InProgress => 'In Progress',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    /**
     * Semantic colour name used by the UI layer for badges.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Open => 'blue',
            self::Pending => 'amber',
            self::InProgress => 'indigo',
            self::Resolved => 'emerald',
            self::Closed => 'slate',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Resolved, self::Closed], true);
    }

    /**
     * Statuses that still need work from an agent.
     *
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return [self::Open->value, self::Pending->value, self::InProgress->value];
    }
}
