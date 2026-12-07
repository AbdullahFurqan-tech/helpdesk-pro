<x-app-layout>
    <x-slot name="title">{{ __('Agent performance') }}</x-slot>

    @php
        $format = fn (?int $minutes): string => \App\Support\ReportMetrics::duration($minutes);
        $totalResolved = $agents->sum('resolved');
        $totalOpen = $agents->sum('open');
    @endphp

    <x-page-header
        :title="__('Agent performance')"
        :description="__('Workload, throughput and punctuality for every agent with work in the period.')"
        :eyebrow="__('Reports')"
    >
        <a href="{{ route('reports.index', $range->query()) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="arrow-left" class="h-4 w-4" />
            {{ __('All reports') }}
        </a>
    </x-page-header>

    @include('reports._nav')
    @include('reports._range')

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="__('Agents with work')" :value="$agents->count()" :hint="__('Assigned in the period')" icon="users" tone="indigo" />
        <x-stat-card :label="__('Resolved')" :value="$totalResolved" :hint="__('Closed by these agents')" icon="check" tone="emerald" />
        <x-stat-card :label="__('Open now')" :value="$totalOpen" :hint="__('Still in their queues')" icon="inbox" tone="blue" />
    </div>

    <div class="mt-4">
        <x-panel :title="__('Per agent')" :description="$range->label()" :padded="false">
            @if ($agents->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No agent activity')" :description="__('Assign and resolve tickets in this period to populate the report.')" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Agent') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Assigned') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Open now') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Avg.') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Median') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('SLA met') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($agents as $row)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3">
                                        <span class="flex items-center gap-2">
                                            <x-avatar :user="$row['user']" size="sm" />
                                            <span class="min-w-0">
                                                <a href="{{ route('users.show', $row['user']) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">
                                                    {{ $row['name'] }}
                                                </a>
                                                <span class="block truncate text-[11px] text-slate-400 dark:text-slate-500">{{ $row['user']->roleLabel() }}</span>
                                            </span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['created'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['open'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-emerald-600 dark:text-emerald-400">{{ $row['resolved'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $format($row['avg']) }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $format($row['median']) }}</td>
                                    <td class="px-5 py-3 text-end">
                                        @if ($row['compliance'] === null)
                                            <span class="text-xs text-slate-400">—</span>
                                        @else
                                            <span class="text-xs font-semibold tabular-nums {{ $row['compliance'] >= 90 ? 'text-emerald-600 dark:text-emerald-400' : ($row['compliance'] >= 70 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                                {{ $row['compliance'] }}%
                                            </span>
                                            <span class="ms-1 text-[10px] text-slate-400 dark:text-slate-500">{{ $row['on_time'] }}/{{ $row['measured'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>
    </div>

    <p class="mt-4 text-[11px] text-slate-400 dark:text-slate-500">
        {{ __('Assigned counts tickets opened in the period. Resolved, average and median count tickets resolved in the period, whichever period they were opened in.') }}
    </p>
</x-app-layout>
