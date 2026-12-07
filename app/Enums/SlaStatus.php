<?php

namespace App\Enums;

/**
 * How healthy a ticket is against its SLA deadline.
 *
 * Normal   — plenty of time left on the response and resolution clocks.
 * AtRisk   — the remaining time is inside the warning window.
 * Breached — a deadline has passed.
 */
enum SlaStatus: string
{
    case Normal = 'normal';
    case AtRisk = 'at_risk';
    case Breached = 'breached';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::AtRisk => 'At risk',
            self::Breached => 'Breached',
        };
    }

    /**
     * Semantic colour name used by the UI layer for badges.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Normal => 'emerald',
            self::AtRisk => 'amber',
            self::Breached => 'rose',
        };
    }

    /**
     * Higher number = more serious, used to pick the worst of two clocks.
     */
    public function severity(): int
    {
        return match ($this) {
            self::Normal => 0,
            self::AtRisk => 1,
            self::Breached => 2,
        };
    }

    /**
     * The most serious of the given states.
     */
    public static function worst(self ...$states): self
    {
        $worst = self::Normal;

        foreach ($states as $state) {
            if ($state->severity() > $worst->severity()) {
                $worst = $state;
            }
        }

        return $worst;
    }
}
