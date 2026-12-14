<?php

namespace App\Support;

use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Events\SlaBreached;
use App\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Owns the two SLA clocks a ticket runs on.
 *
 * Every ticket has a response deadline (time to a first public staff reply)
 * and a resolution deadline (time to resolve). A clock stops once the thing it
 * measures has happened; a settled ticket runs no clocks at all. The remaining
 * time decides the state: normal, at risk (inside the warning window) or
 * breached.
 *
 * The state is also written to the ticket so the queue can filter on it
 * cheaply and so escalation happens exactly once; the displayed state is
 * always recomputed from the deadlines, never trusted from the row.
 */
final class SlaTracker
{
    /**
     * When the first response is due for a ticket opened now.
     */
    public static function responseDeadline(
        TicketPriority $priority,
        ?int $departmentId = null,
        ?CarbonInterface $from = null,
    ): Carbon {
        return self::from($from)->addHours(TicketMeta::firstResponseHours($priority, $departmentId));
    }

    /**
     * When the ticket itself is due for a ticket opened now.
     */
    public static function resolutionDeadline(
        TicketPriority $priority,
        ?int $departmentId = null,
        ?CarbonInterface $from = null,
    ): Carbon {
        return self::from($from)->addHours(TicketMeta::resolutionHours($priority, $departmentId));
    }

    /**
     * Both deadlines for a ticket opened now, from one rule lookup.
     *
     * @return array{response_due_at: Carbon, due_at: Carbon}
     */
    public static function deadlines(
        TicketPriority $priority,
        ?int $departmentId = null,
        ?CarbonInterface $from = null,
    ): array {
        $hours = TicketMeta::slaHours($priority, $departmentId);
        $start = self::from($from);

        return [
            'response_due_at' => $start->copy()->addHours($hours['first_response']),
            'due_at' => $start->copy()->addHours($hours['resolution']),
        ];
    }

    /**
     * The state of one clock.
     *
     * A ticket is at risk when the remaining time is inside the configured
     * share of the window (a quarter by default), with a floor so very short
     * SLAs still get a usable warning instead of flicking straight to breached.
     */
    public static function state(
        ?CarbonInterface $deadline,
        ?CarbonInterface $openedAt = null,
        ?CarbonInterface $now = null,
    ): SlaStatus {
        if ($deadline === null) {
            return SlaStatus::Normal;
        }

        $now = self::from($now);
        $deadline = self::from($deadline);

        if ($now->greaterThanOrEqualTo($deadline)) {
            return SlaStatus::Breached;
        }

        $openedAt = $openedAt === null ? $deadline->copy()->subDay() : self::from($openedAt);

        $window = max(60, $deadline->getTimestamp() - $openedAt->getTimestamp());
        $percent = max(1, min(90, (int) config('helpdesk.sla.at_risk_percent', 25)));
        $floorMinutes = max(1, (int) config('helpdesk.sla.at_risk_min_minutes', 15));

        $threshold = max((int) round($window * $percent / 100), $floorMinutes * 60);

        return $deadline->getTimestamp() - $now->getTimestamp() <= $threshold
            ? SlaStatus::AtRisk
            : SlaStatus::Normal;
    }

    /**
     * The worst of the ticket's two still-running clocks.
     */
    public static function ticketState(Ticket $ticket, ?CarbonInterface $now = null): SlaStatus
    {
        if ($ticket->status->isFinal()) {
            return SlaStatus::Normal;
        }

        $response = $ticket->first_response_at === null
            ? self::state($ticket->response_due_at, $ticket->created_at, $now)
            : SlaStatus::Normal;

        $resolution = $ticket->resolved_at === null
            ? self::state($ticket->due_at, $ticket->created_at, $now)
            : SlaStatus::Normal;

        return SlaStatus::worst($response, $resolution);
    }

    /**
     * Store the current state and raise the escalation event once per ticket.
     */
    public static function sync(Ticket $ticket, ?CarbonInterface $now = null): SlaStatus
    {
        $state = self::ticketState($ticket, $now);

        if ($ticket->sla_status !== $state) {
            $ticket->forceFill(['sla_status' => $state])->saveQuietly();
        }

        if ($state === SlaStatus::Breached && $ticket->escalated_at === null) {
            SlaBreached::dispatch($ticket);
        }

        return $state;
    }

    /**
     * Refresh every active ticket, as the scheduler does every five minutes.
     *
     * @return array{checked: int, at_risk: int, breached: int}
     */
    public static function sweep(?CarbonInterface $now = null): array
    {
        $stats = ['checked' => 0, 'at_risk' => 0, 'breached' => 0];

        Ticket::query()
            ->whereIn('status', TicketStatus::activeValues())
            ->where(function (Builder $query): void {
                $query->whereNotNull('due_at')->orWhereNotNull('response_due_at');
            })
            ->orderBy('id')
            ->chunkById(200, function (Collection $tickets) use (&$stats, $now): void {
                /** @var Ticket $ticket */
                foreach ($tickets as $ticket) {
                    $stats['checked']++;

                    match (self::sync($ticket, $now)) {
                        SlaStatus::AtRisk => $stats['at_risk']++,
                        SlaStatus::Breached => $stats['breached']++,
                        SlaStatus::Normal => null,
                    };
                }
            });

        return $stats;
    }

    private static function from(?CarbonInterface $moment): Carbon
    {
        return $moment === null ? now() : Carbon::instance($moment);
    }
}
