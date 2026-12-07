<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
            self::Urgent => 'Urgent',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Low => 'slate',
            self::Medium => 'blue',
            self::High => 'orange',
            self::Urgent => 'red',
        };
    }

    /**
     * The next priority up, used when an SLA breach is escalated.
     * The most urgent priority stays where it is.
     */
    public function escalate(): self
    {
        return match ($this) {
            self::Low => self::Medium,
            self::Medium => self::High,
            self::High, self::Urgent => self::Urgent,
        };
    }

    /**
     * Higher number = more urgent, handy for sorting.
     */
    public function weight(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Medium => 2,
            self::High => 3,
            self::Urgent => 4,
        };
    }
}
