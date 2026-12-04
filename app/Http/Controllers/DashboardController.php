<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();
        $canManage = $user->isAdmin() || $user->isAgent();

        // Agents and admins see the whole queue, requesters only their own tickets.
        $base = fn (): Builder => Ticket::query()
            ->when(! $canManage, fn (Builder $query) => $query->where('user_id', $user->id));

        $statusCounts = $this->statusCounts($base());
        $total = $statusCounts->sum();

        $priorityCounts = (clone $base())
            ->selectRaw('priority, count(*) as aggregate')
            ->groupBy('priority')
            ->pluck('aggregate', 'priority');

        $resolvedLastMonth = (clone $base())
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '>=', now()->subDays(30))
            ->count();

        $avgFirstResponse = $this->averageFirstResponse($base());

        $overdue = (clone $base())
            ->active()
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();

        $unassigned = (clone $base())
            ->active()
            ->unassigned()
            ->count();

        $recent = (clone $base())
            ->with(['requester', 'agent', 'department', 'category'])
            ->latest()
            ->limit(8)
            ->get();

        $workload = $canManage
            ? User::query()
                ->whereHas('role', fn (Builder $query) => $query->where('name', Role::AGENT))
                ->withCount([
                    'assignedTickets as active_count' => fn (Builder $query) => $query
                        ->whereIn('status', TicketStatus::activeValues()),
                    'assignedTickets as resolved_count' => fn (Builder $query) => $query
                        ->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value]),
                ])
                ->orderByDesc('active_count')
                ->limit(5)
                ->get()
            : collect();

        $maxLoad = max(1, (int) $workload->max('active_count'));

        return view('dashboard', [
            'statusCounts' => $statusCounts,
            'statusTotal' => $total,
            'priorityCounts' => $priorityCounts,
            'resolvedLastMonth' => $resolvedLastMonth,
            'avgFirstResponse' => $avgFirstResponse,
            'overdue' => $overdue,
            'unassigned' => $unassigned,
            'recent' => $recent,
            'workload' => $workload,
            'maxLoad' => $maxLoad,
            'canManage' => $canManage,
        ]);
    }

    /**
     * Ticket counts keyed by status value.
     *
     * @return Collection<string, int>
     */
    private function statusCounts(Builder $query): Collection
    {
        $counts = $query
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(TicketStatus::cases())
            ->mapWithKeys(fn (TicketStatus $status) => [
                $status->value => (int) ($counts[$status->value] ?? 0),
            ]);
    }

    /**
     * Mean minutes between a ticket being opened and its first agent reply.
     */
    private function averageFirstResponse(Builder $query): ?int
    {
        $minutes = $query
            ->whereNotNull('first_response_at')
            ->get(['created_at', 'first_response_at'])
            ->map(fn (Ticket $ticket) => $ticket->created_at->diffInMinutes($ticket->first_response_at))
            ->filter(fn (int $value) => $value >= 0);

        return $minutes->isEmpty() ? null : (int) round($minutes->avg());
    }
}
