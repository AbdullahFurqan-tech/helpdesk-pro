<x-app-layout>
    <x-slot name="title">{{ __('Reports') }}</x-slot>

    @php
        $created = $totals['total'];
        $resolvedInPeriod = $totals['resolved'];
        $delta = $previous['total'] > 0
            ? (int) round(($created - $previous['total']) / $previous['total'] * 100)
            : null;

        $reports = [
            [
                'route' => 'reports.volume',
                'title' => __('Ticket volume'),
                'description' => __('How many tickets arrive, how many leave and where they sit.'),
                'icon' => 'inbox',
            ],
            [
                'route' => 'reports.resolution',
                'title' => __('Resolution time'),
                'description' => __('Average and median time to resolve, sliced by priority and department.'),
                'icon' => 'clock',
            ],
            [
                'route' => 'reports.agents',
                'title' => __('Agent performance'),
                'description' => __('Workload, throughput, resolution speed and SLA punctuality per agent.'),
                'icon' => 'users',
            ],
            [
                'route' => 'reports.departments',
                'title' => __('Department performance'),
                'description' => __('Intake and closure per support team, with compliance at a glance.'),
                'icon' => 'building',
            ],
            [
                'route' => 'reports.sla',
                'title' => __('SLA compliance'),
                'description' => __('Tickets resolved within their deadline and the live state of the queue.'),
                'icon' => 'shield',
            ],
            [
                'route' => 'reports.customers',
                'title' => __('Customer activity'),
                'description' => __('Who opens the most tickets and how much conversation they add.'),
                'icon' => 'user',
            ],
        ];
    @endphp

    <x-page-header
        :title="__('Reports')"
        :description="__('Pick a period and a report. Every figure is read from the ticket data, not estimated.')"
        :eyebrow="__('Administration')"
    >
        <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="chart" class="h-4 w-4 text-slate-400" />
            {{ $range->label() }}
        </span>
    </x-page-header>

    @include('reports._nav')
    @include('reports._range')

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            :label="__('Tickets created')"
            :value="$created"
            :hint="$delta === null ? __('No previous period') : __(':value% vs previous period', ['value' => ($delta > 0 ? '+' : '').$delta])"
            icon="inbox"
            tone="indigo"
        />
        <x-stat-card
            :label="__('Resolved in period')"
            :value="$resolvedInPeriod"
            :hint="__('Tickets closed during the period')"
            icon="check"
            tone="emerald"
        />
        <x-stat-card
            :label="__('Avg. resolution')"
            :value="\App\Support\ReportMetrics::duration($resolution['avg'])"
            :hint="__('Median :value', ['value' => \App\Support\ReportMetrics::duration($resolution['median'])])"
            icon="clock"
            tone="amber"
        />
        <x-stat-card
            :label="__('SLA compliance')"
            :value="$resolution['compliance'] === null ? '—' : $resolution['compliance'].'%'"
            :hint="__('Resolved inside the due date')"
            icon="shield"
            tone="blue"
        />
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($reports as $report)
            <a
                href="{{ route($report['route'], $range->query()) }}"
                class="group flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/[0.03] transition hover:border-indigo-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/40"
            >
                <div class="flex items-start justify-between gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                        <x-nav-icon :name="$report['icon']" class="h-[18px] w-[18px]" />
                    </span>
                    <x-nav-icon name="chevron-right" class="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-500 dark:text-slate-600" />
                </div>

                <h2 class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ $report['title'] }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $report['description'] }}</p>
            </a>
        @endforeach
    </div>

    <p class="mt-4 text-[11px] text-slate-400 dark:text-slate-500">
        {{ __('This period covers :agents agents and :customers customers.', ['agents' => $agents, 'customers' => $customers]) }}
        {{ __('SLA figures use the deadline stored on each ticket at the time it was resolved.') }}
    </p>
</x-app-layout>
