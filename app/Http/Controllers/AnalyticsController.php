<?php

namespace App\Http\Controllers;

use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Support\ReportMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class AnalyticsController extends Controller
{
    public function index(): View
    {
        $start = now()->subDays(13)->startOfDay();

        $statusCounts = Ticket::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $priorityCounts = Ticket::query()
            ->selectRaw('priority, count(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $createdByDay = Ticket::query()
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->where('created_at', '>=', $start)
            ->groupBy('day')
            ->pluck('total', 'day');

        $resolvedByDay = Ticket::query()
            ->selectRaw('date(resolved_at) as day, count(*) as total')
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '>=', $start)
            ->groupBy('day')
            ->pluck('total', 'day');

        $series = collect(range(0, 13))->map(function (int $offset) use ($start, $createdByDay, $resolvedByDay): array {
            $day = $start->copy()->addDays($offset);
            $key = $day->toDateString();

            return [
                'label' => $day->format('M j'),
                'created' => (int) ($createdByDay[$key] ?? 0),
                'resolved' => (int) ($resolvedByDay[$key] ?? 0),
            ];
        });

        $maxSeries = max(1, $series->max(fn (array $row) => max($row['created'], $row['resolved'])));

        // Averages and the on-time share are computed by the database, so a
        // long ticket history is never loaded into memory.
        $firstResponseAverage = ReportMetrics::averageMinutes(
            Ticket::query()->whereNotNull('first_response_at'),
            'created_at',
            'first_response_at',
        );

        $resolutionAverage = ReportMetrics::averageMinutes(
            Ticket::query()->whereNotNull('resolved_at'),
            'created_at',
            'resolved_at',
        );

        $slaSample = Ticket::query()
            ->whereNotNull('due_at')
            ->whereNotNull('resolved_at')
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when resolved_at <= due_at then 1 else 0 end) as on_time')
            ->first();

        $onTime = (int) ($slaSample->on_time ?? 0);
        $measured = (int) ($slaSample->total ?? 0);

        // Written by the five-minute SLA check, so this is the last known state.
        $slaCounts = Ticket::query()
            ->active()
            ->selectRaw('sla_status, count(*) as total')
            ->groupBy('sla_status')
            ->pluck('total', 'sla_status');

        return view('analytics.index', [
            'totals' => [
                'tickets' => Ticket::query()->count(),
                'open' => Ticket::query()->active()->count(),
                'resolved' => $statusCounts[TicketStatus::Resolved->value] ?? 0,
                'unassigned' => Ticket::query()->whereNull('assigned_to')->active()->count(),
            ],
            'averages' => [
                'first_response' => $firstResponseAverage,
                'resolution' => $resolutionAverage,
                'sla' => $measured === 0 ? null : (int) round($onTime / $measured * 100),
                'sla_sample' => $measured,
            ],
            'series' => $series,
            'maxSeries' => $maxSeries,
            'statusCounts' => $statusCounts,
            'priorityCounts' => $priorityCounts,
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'slaStates' => SlaStatus::cases(),
            'slaCounts' => $slaCounts,
            'departments' => Department::query()
                ->withCount(['tickets'])
                ->orderByDesc('tickets_count')
                ->get(),
            'agents' => User::query()
                ->whereHas('assignedTickets')
                ->withCount([
                    'assignedTickets as active_count' => fn ($query) => $query->active(),
                    'assignedTickets as resolved_count' => fn ($query) => $query
                        ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value]),
                    'assignedTickets as assigned_total' => fn ($query) => $query,
                ])
                ->orderByDesc('resolved_count')
                ->orderBy('name')
                ->limit(8)
                ->get(),
            'periodStart' => Carbon::parse($start)->format('M j'),
            'periodEnd' => now()->format('M j, Y'),
        ]);
    }
}
