<?php

namespace App\Support;

use App\Enums\SlaStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Every number the dashboard and the reports show.
 *
 * One class answers them all so two screens can never disagree: the dashboard
 * and the reports read the same queries. A viewer may be supplied to limit the
 * figures to the tickets that person is allowed to see; reports never pass one
 * because they are an administration capability.
 */
final class ReportMetrics
{
    public function __construct(private readonly ?User $viewer = null) {}

    /**
     * Tickets the viewer may read.
     *
     * @return Builder<Ticket>
     */
    public function query(): Builder
    {
        $query = Ticket::query();

        if ($this->viewer !== null) {
            $query->visibleTo($this->viewer);
        }

        return $query;
    }

    /**
     * Status counts, keyed by status value, with every status always present.
     *
     * @return array<string, int>
     */
    public function statusCounts(?ReportRange $range = null): array
    {
        $counts = $this->scoped($range)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];

        foreach (TicketStatus::cases() as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $result;
    }

    /**
     * @return array<string, int>
     */
    public function priorityCounts(?ReportRange $range = null): array
    {
        $counts = $this->scoped($range)
            ->selectRaw('priority, count(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $result = [];

        foreach (TicketPriority::cases() as $priority) {
            $result[$priority->value] = (int) ($counts[$priority->value] ?? 0);
        }

        return $result;
    }

    /**
     * Tickets per department, busiest first.
     *
     * @return Collection<int, array{name: string, department: Department|null, total: int}>
     */
    public function departmentCounts(?ReportRange $range = null): Collection
    {
        $counts = $this->groupedCounts($this->scoped($range), 'department_id');

        $rows = Department::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Department $department): array => [
                'name' => $department->name,
                'department' => $department,
                'total' => (int) ($counts[(string) $department->getKey()] ?? 0),
            ]);

        if (($counts[''] ?? 0) > 0) {
            $rows->push([
                'name' => __('Unassigned'),
                'department' => null,
                'total' => (int) $counts[''],
            ]);
        }

        return $rows->sortByDesc('total')->values();
    }

    /**
     * The four headline numbers plus the counters shown beside them.
     *
     * @return array{total: int, open: int, pending: int, in_progress: int, resolved: int, closed: int, active: int, unassigned: int}
     */
    public function totals(?ReportRange $range = null): array
    {
        $status = $this->statusCounts($range);
        $unassigned = (int) $this->scoped($range)
            ->active()
            ->unassigned()
            ->count();

        return [
            'total' => array_sum($status),
            'open' => $status[TicketStatus::Open->value],
            'pending' => $status[TicketStatus::Pending->value],
            'in_progress' => $status[TicketStatus::InProgress->value],
            'resolved' => $status[TicketStatus::Resolved->value],
            'closed' => $status[TicketStatus::Closed->value],
            'active' => $status[TicketStatus::Open->value]
                + $status[TicketStatus::Pending->value]
                + $status[TicketStatus::InProgress->value],
            'unassigned' => $unassigned,
        ];
    }

    /**
     * One row per calendar day: how many tickets were opened and resolved.
     *
     * @return Collection<int, array{date: string, label: string, created: int, resolved: int}>
     */
    public function dailySeries(ReportRange $range): Collection
    {
        $created = $this->scoped($range)
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $resolved = $this->query()
            ->whereBetween('resolved_at', [$range->from, $range->to])
            ->selectRaw('date(resolved_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $series = collect();
        $day = $range->from->copy()->startOfDay();

        while ($day->lessThanOrEqualTo($range->to)) {
            $key = $day->toDateString();

            $series->push([
                'date' => $key,
                'label' => $day->format('M j'),
                'created' => (int) ($created[$key] ?? 0),
                'resolved' => (int) ($resolved[$key] ?? 0),
            ]);

            $day->addDay();
        }

        return $series;
    }

    /**
     * Active tickets by their stored SLA snapshot, with every state present.
     *
     * @return array<string, int>
     */
    public function slaStateCounts(): array
    {
        $counts = $this->query()
            ->active()
            ->selectRaw('sla_status, count(*) as total')
            ->groupBy('sla_status')
            ->pluck('total', 'sla_status');

        $result = [];

        foreach (SlaStatus::cases() as $state) {
            $result[$state->value] = (int) ($counts[$state->value] ?? 0);
        }

        return $result;
    }

    public function escalatedCount(ReportRange $range): int
    {
        return $this->query()
            ->whereBetween('escalated_at', [$range->from, $range->to])
            ->count();
    }

    /**
     * Active tickets whose resolution deadline has passed.
     */
    public function overdueCount(): int
    {
        return $this->query()
            ->active()
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();
    }

    /**
     * Mean minutes from opening a ticket to its first public staff reply.
     */
    public function averageFirstResponse(?ReportRange $range = null): ?int
    {
        $query = $this->query()->whereNotNull('first_response_at');

        if ($range !== null) {
            $query->whereBetween('created_at', [$range->from, $range->to]);
        }

        return self::averageMinutes($query, 'created_at', 'first_response_at');
    }

    /**
     * Mean minutes between two columns, computed by the database.
     *
     * The whole history never has to be loaded to average it. Minute
     * arithmetic differs per driver, so the expression follows the
     * connection in use. An empty set returns null.
     */
    public static function averageMinutes(Builder $query, string $from, string $to): ?int
    {
        $expression = match ($query->getConnection()->getDriverName()) {
            'sqlite' => "avg((julianday({$to}) - julianday({$from})) * 1440)",
            'pgsql' => "avg(extract(epoch from ({$to} - {$from})) / 60)",
            default => "avg(timestampdiff(minute, {$from}, {$to}))",
        };

        $row = $query->selectRaw("{$expression} as avg_minutes")->first();

        return $row?->avg_minutes === null ? null : (int) round((float) $row->avg_minutes);
    }

    /**
     * One row per agent: what they were given, what is still open and how
     * quickly the tickets resolved in the period were closed.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function agentPerformance(ReportRange $range): Collection
    {
        $created = $this->groupedCounts($this->scoped($range)->whereNotNull('assigned_to'), 'assigned_to');
        $open = $this->groupedCounts($this->query()->whereNotNull('assigned_to')->active(), 'assigned_to');

        $resolved = $this->resolvedIn($range)
            ->whereNotNull('assigned_to')
            ->get(['assigned_to', 'created_at', 'resolved_at', 'due_at']);

        $ids = $created->keys()
            ->merge($open->keys())
            ->merge($resolved->pluck('assigned_to')->map(fn ($id) => (string) $id))
            ->unique()
            ->filter()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $users = User::query()->whereIn('id', $ids)->get()->keyBy('id');

        return $ids
            ->map(function (string $id) use ($created, $open, $resolved, $users): ?array {
                $user = $users->get((int) $id);

                if ($user === null) {
                    return null;
                }

                $summary = $this->summarize(
                    $resolved->where('assigned_to', (int) $id)->values()
                );

                return [
                    'user' => $user,
                    'name' => $user->name,
                    'created' => (int) ($created[$id] ?? 0),
                    'open' => (int) ($open[$id] ?? 0),
                ] + $summary;
            })
            ->filter()
            ->sortByDesc('resolved')
            ->values();
    }

    /**
     * One row per department: intake, current load and how well it closes.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function departmentPerformance(ReportRange $range): Collection
    {
        $created = $this->groupedCounts($this->scoped($range), 'department_id');
        $open = $this->groupedCounts($this->query()->active(), 'department_id');

        $resolved = $this->resolvedIn($range)->get(['department_id', 'created_at', 'resolved_at', 'due_at']);

        $rows = Department::query()
            ->orderBy('name')
            ->get()
            ->map(function (Department $department) use ($created, $open, $resolved): array {
                $key = (string) $department->getKey();

                return [
                    'department' => $department,
                    'name' => $department->name,
                    'created' => (int) ($created[$key] ?? 0),
                    'open' => (int) ($open[$key] ?? 0),
                ] + $this->summarize($resolved->where('department_id', $department->getKey())->values());
            });

        if (($created[''] ?? 0) > 0) {
            $rows->push([
                'department' => null,
                'name' => __('Unassigned'),
                'created' => (int) $created[''],
                'open' => (int) ($open[''] ?? 0),
            ] + $this->summarize($resolved->whereNull('department_id')->values()));
        }

        return $rows->sortByDesc('created')->values();
    }

    /**
     * Resolution-time summary plus the same figures per priority and department.
     *
     * @return array{overall: array<string, int|null>, by_priority: Collection, by_department: Collection}
     */
    public function resolutionReport(ReportRange $range): array
    {
        $tickets = $this->resolvedIn($range)->get(['priority', 'department_id', 'created_at', 'resolved_at', 'due_at']);

        $byPriority = collect(TicketPriority::cases())
            ->map(fn (TicketPriority $priority): array => [
                'priority' => $priority,
                'name' => $priority->label(),
            ] + $this->summarize($tickets->where('priority', $priority)->values()))
            ->filter(fn (array $row): bool => $row['resolved'] > 0)
            ->values();

        $byDepartment = Department::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Department $department): array => [
                'department' => $department,
                'name' => $department->name,
            ] + $this->summarize($tickets->where('department_id', $department->getKey())->values()))
            ->filter(fn (array $row): bool => $row['resolved'] > 0)
            ->sortByDesc('resolved')
            ->values();

        return [
            'overall' => $this->summarize($tickets),
            'by_priority' => $byPriority,
            'by_department' => $byDepartment,
        ];
    }

    /**
     * Compliance for the period plus the live SLA state of the active queue.
     *
     * @return array<string, mixed>
     */
    public function slaReport(ReportRange $range): array
    {
        $resolution = $this->resolutionReport($range);

        $late = $this->resolvedIn($range)
            ->whereNotNull('due_at')
            ->whereColumn('resolved_at', '>', 'due_at')
            ->count();

        return [
            'overall' => $resolution['overall'],
            'by_priority' => $resolution['by_priority'],
            'by_department' => $resolution['by_department'],
            'breached_resolved' => $late,
            'escalated' => $this->escalatedCount($range),
            'active' => $this->slaStateCounts(),
        ];
    }

    /**
     * Who is opening tickets in the period and how much conversation they add.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function customerActivity(ReportRange $range): Collection
    {
        $opened = $this->groupedCounts($this->scoped($range), 'user_id');
        $ids = $opened->keys()->filter()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $open = $this->groupedCounts($this->query()->whereIn('user_id', $ids)->active(), 'user_id');
        $resolved = $this->groupedCounts(
            $this->query()
                ->whereIn('user_id', $ids)
                ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value]),
            'user_id'
        );

        $replies = TicketReply::query()
            ->whereIn('user_id', $ids)
            ->where('is_internal', false)
            ->whereBetween('created_at', [$range->from, $range->to])
            ->selectRaw('user_id, count(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $lastActivity = $this->scoped($range)
            ->whereIn('user_id', $ids)
            ->selectRaw('user_id, max(created_at) as last_at')
            ->groupBy('user_id')
            ->pluck('last_at', 'user_id');

        $users = User::query()->whereIn('id', $ids)->get()->keyBy('id');

        return $ids
            ->map(function (string $id) use ($opened, $open, $resolved, $replies, $lastActivity, $users): ?array {
                $user = $users->get((int) $id);

                if ($user === null) {
                    return null;
                }

                $lastAt = $lastActivity[$id] ?? null;

                return [
                    'user' => $user,
                    'name' => $user->name,
                    'opened' => (int) ($opened[$id] ?? 0),
                    'open' => (int) ($open[$id] ?? 0),
                    'resolved' => (int) ($resolved[$id] ?? 0),
                    'replies' => (int) ($replies[$id] ?? 0),
                    'last_at' => $lastAt === null ? null : Carbon::parse($lastAt),
                ];
            })
            ->filter()
            ->sortByDesc('opened')
            ->values();
    }

    /**
     * Render a minute count as a short human duration.
     */
    public static function duration(?int $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        if ($minutes < 60) {
            return $minutes.'m';
        }

        $hours = intdiv($minutes, 60);

        if ($hours < 24) {
            return $hours.'h '.($minutes % 60).'m';
        }

        return intdiv($hours, 24).'d '.($hours % 24).'h';
    }

    /**
     * Tickets created inside the range that the viewer may see.
     *
     * @return Builder<Ticket>
     */
    private function scoped(?ReportRange $range): Builder
    {
        $query = $this->query();

        if ($range !== null) {
            $query->whereBetween('created_at', [$range->from, $range->to]);
        }

        return $query;
    }

    /**
     * Resolved inside the range, whichever period they were opened in.
     *
     * @return Builder<Ticket>
     */
    private function resolvedIn(ReportRange $range): Builder
    {
        return $this->query()->whereBetween('resolved_at', [$range->from, $range->to]);
    }

    /**
     * Count rows per foreign key. The key is normalised to a string so a null
     * group and an integer group never collide.
     *
     * @param  Builder<Ticket>  $query
     * @return Collection<string, int>
     */
    private function groupedCounts(Builder $query, string $column): Collection
    {
        return $query
            ->selectRaw($column.' as group_key, count(*) as total')
            ->groupBy($column)
            ->get()
            ->mapWithKeys(fn ($row): array => [(string) $row->group_key => (int) $row->total]);
    }

    /**
     * Volume, speed and punctuality of a set of resolved tickets.
     *
     * @param  Collection<int, Ticket>  $tickets
     * @return array{resolved: int, avg: int|null, median: int|null, on_time: int, measured: int, compliance: int|null}
     */
    private function summarize(Collection $tickets): array
    {
        $minutes = $tickets
            ->map(fn (Ticket $ticket): int => max(0, (int) $ticket->created_at->diffInMinutes($ticket->resolved_at)))
            ->sort()
            ->values();

        $measured = $tickets->filter(fn (Ticket $ticket): bool => $ticket->due_at !== null)->count();

        $onTime = $tickets
            ->filter(fn (Ticket $ticket): bool => $ticket->due_at !== null && $ticket->resolved_at->lessThanOrEqualTo($ticket->due_at))
            ->count();

        return [
            'resolved' => $tickets->count(),
            'avg' => $minutes->isEmpty() ? null : (int) round($minutes->avg()),
            'median' => $this->median($minutes),
            'on_time' => $onTime,
            'measured' => $measured,
            'compliance' => $measured === 0 ? null : (int) round($onTime / $measured * 100),
        ];
    }

    /**
     * @param  Collection<int, int>  $sorted
     */
    private function median(Collection $sorted): ?int
    {
        $count = $sorted->count();

        if ($count === 0) {
            return null;
        }

        $middle = intdiv($count, 2);

        return $count % 2 === 1
            ? (int) $sorted[$middle]
            : (int) round(($sorted[$middle - 1] + $sorted[$middle]) / 2);
    }
}
