<?php

namespace App\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Priority;
use App\Models\SlaRule;
use App\Models\TicketStatusSetting;
use Illuminate\Support\Collection;

/**
 * Read helpers for the admin-managed priority, status and SLA configuration.
 */
final class TicketMeta
{
    /**
     * @return Collection<string, Priority>
     */
    public static function priorities(): Collection
    {
        return Priority::query()->orderBy('sort_order')->orderBy('id')->get()->keyBy('key');
    }

    /**
     * Priorities a ticket may be created with.
     *
     * @return array<int, TicketPriority>
     */
    public static function activePriorities(): array
    {
        $configured = self::priorities()
            ->filter(fn (Priority $priority) => $priority->is_active)
            ->keys()
            ->all();

        $cases = array_values(array_filter(
            TicketPriority::cases(),
            fn (TicketPriority $priority) => in_array($priority->value, $configured, true),
        ));

        return $cases === [] ? TicketPriority::cases() : $cases;
    }

    /**
     * @return array<int, TicketStatus>
     */
    public static function activeStatuses(): array
    {
        $configured = TicketStatusSetting::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('key')
            ->all();

        $cases = array_values(array_filter(
            TicketStatus::cases(),
            fn (TicketStatus $status) => in_array($status->value, $configured, true),
        ));

        return $cases === [] ? TicketStatus::cases() : $cases;
    }

    public static function priority(TicketPriority|string $priority): ?Priority
    {
        return Priority::forKey($priority);
    }

    /**
     * Hours until the first response is due for this priority/department.
     */
    public static function firstResponseHours(TicketPriority $priority, ?int $departmentId = null): int
    {
        return SlaRule::resolve($priority, $departmentId)?->first_response_hours
            ?? self::priority($priority)?->first_response_hours
            ?? 8;
    }

    /**
     * Hours until the ticket is due for this priority/department.
     */
    public static function resolutionHours(TicketPriority $priority, ?int $departmentId = null): int
    {
        return SlaRule::resolve($priority, $departmentId)?->resolution_hours
            ?? self::priority($priority)?->resolution_hours
            ?? 72;
    }

    /**
     * Status options an agent may move a ticket to, honouring the configured
     * active statuses but always allowing the ticket's current status.
     */
    public static function transitions(TicketStatus $current): array
    {
        $statuses = self::activeStatuses();

        if (! in_array($current, $statuses, true)) {
            $statuses[] = $current;
        }

        return $statuses;
    }
}
