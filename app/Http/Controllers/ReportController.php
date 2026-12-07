<?php

namespace App\Http\Controllers;

use App\Support\ReportMetrics;
use App\Support\ReportRange;
use Illuminate\Contracts\View\View;

/**
 * The six desk reports. Access is the `reports.view` permission, applied on the
 * route group, so every method reads the whole desk rather than one viewer's
 * slice of it.
 */
class ReportController extends Controller
{
    public function index(): View
    {
        $range = $this->range();
        $metrics = new ReportMetrics;

        return view('reports.index', [
            'range' => $range,
            'totals' => $metrics->totals($range),
            'previous' => $metrics->totals($range->previous()),
            'resolution' => $metrics->resolutionReport($range)['overall'],
            'sla' => $metrics->slaReport($range),
            'agents' => $metrics->agentPerformance($range)->count(),
            'customers' => $metrics->customerActivity($range)->count(),
        ]);
    }

    public function volume(): View
    {
        $range = $this->range();
        $metrics = new ReportMetrics;
        $series = $metrics->dailySeries($range);

        return view('reports.volume', [
            'range' => $range,
            'totals' => $metrics->totals($range),
            'previous' => $metrics->totals($range->previous()),
            'series' => $series,
            'maxSeries' => max(1, $series->max(fn (array $row): int => max($row['created'], $row['resolved']))),
            'statusCounts' => $metrics->statusCounts($range),
            'priorityCounts' => $metrics->priorityCounts($range),
            'departmentCounts' => $metrics->departmentCounts($range),
        ]);
    }

    public function resolutionTime(): View
    {
        $range = $this->range();

        return view('reports.resolution', [
            'range' => $range,
            'report' => (new ReportMetrics)->resolutionReport($range),
        ]);
    }

    public function agents(): View
    {
        $range = $this->range();

        return view('reports.agents', [
            'range' => $range,
            'agents' => (new ReportMetrics)->agentPerformance($range),
        ]);
    }

    public function departments(): View
    {
        $range = $this->range();

        return view('reports.departments', [
            'range' => $range,
            'departments' => (new ReportMetrics)->departmentPerformance($range),
        ]);
    }

    public function sla(): View
    {
        $range = $this->range();

        return view('reports.sla', [
            'range' => $range,
            'report' => (new ReportMetrics)->slaReport($range),
        ]);
    }

    public function customers(): View
    {
        $range = $this->range();

        return view('reports.customers', [
            'range' => $range,
            'customers' => (new ReportMetrics)->customerActivity($range),
        ]);
    }

    private function range(): ReportRange
    {
        return ReportRange::fromRequest(
            request()->query('from'),
            request()->query('to'),
        );
    }
}
