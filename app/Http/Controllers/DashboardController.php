<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\ReportMetrics;
use App\Support\ReportRange;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();
        $canManage = $user->canManageTickets();

        // Every figure follows the same visibility rule as the ticket queue.
        $metrics = new ReportMetrics($user);
        $range = ReportRange::trailing(14);

        $totals = $metrics->totals();
        $statusCounts = $metrics->statusCounts();
        $priorityCounts = $metrics->priorityCounts();
        $departmentCounts = $metrics->departmentCounts();
        $series = $metrics->dailySeries($range);
        $slaCounts = $metrics->slaStateCounts();

        $recent = Ticket::query()
            ->visibleTo($user)
            ->with(['requester', 'agent', 'department', 'category'])
            ->latest()
            ->limit(6)
            ->get();

        return view('dashboard', [
            'totals' => $totals,
            'statusCounts' => $statusCounts,
            'priorityCounts' => $priorityCounts,
            'departmentCounts' => $departmentCounts,
            'series' => $series,
            'maxSeries' => max(1, $series->max(fn (array $row): int => max($row['created'], $row['resolved']))),
            'slaCounts' => $slaCounts,
            'slaTotal' => array_sum($slaCounts),
            'escalated' => $metrics->escalatedCount($range),
            'overdue' => $metrics->overdueCount(),
            'avgFirstResponse' => $metrics->averageFirstResponse(),
            'agents' => $canManage ? $metrics->agentPerformance($range)->take(6) : collect(),
            'recent' => $recent,
            'canManage' => $canManage,
            'periodStart' => $range->from->format('M j'),
            'periodEnd' => $range->to->format('M j, Y'),
        ]);
    }
}
