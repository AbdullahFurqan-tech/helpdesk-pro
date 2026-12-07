<x-app-layout>
    <x-slot name="title">{{ __('Department performance') }}</x-slot>

    @php
        $format = fn (?int $minutes): string => \App\Support\ReportMetrics::duration($minutes);
        $totalCreated = $departments->sum('created');
        $totalResolved = $departments->sum('resolved');
        $totalOpen = $departments->sum('open');
    @endphp

    <x-page-header
        :title="__('Department performance')"
        :description="__('Intake, backlog and closure for every support team.')"
        :eyebrow="__('Reports')"
    >
        <a href="{{ route('reports.index', $range->query()) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="arrow-left" class="h-4 w-4" />
            {{ __('All reports') }}
        </a>
    </x-page-header>

    @include('reports._nav')
    @include('reports._range')

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card :label="__('Tickets created')" :value="$totalCreated" :hint="__('Across all departments')" icon="inbox" tone="indigo" />
        <x-stat-card :label="__('Resolved')" :value="$totalResolved" :hint="__('Closed in the period')" icon="check" tone="emerald" />
        <x-stat-card :label="__('Open now')" :value="$totalOpen" :hint="__('Still in the queues')" icon="clock" tone="blue" />
        <x-stat-card :label="__('Departments')" :value="$departments->count()" :hint="__('With work in the period')" icon="building" tone="amber" />
    </div>

    <div class="mt-4">
        <x-panel :title="__('Per department')" :description="$range->label()" :padded="false">
            @if ($departments->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No department activity')" :description="__('Tickets routed to a department will appear here.')" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Department') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Created') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Open now') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Avg.') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Median') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('SLA met') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($departments as $row)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3 text-sm font-medium text-slate-900 dark:text-white">
                                        @if ($row['department'])
                                            <a href="{{ route('departments.index') }}" class="hover:text-indigo-600 dark:hover:text-indigo-300">{{ $row['name'] }}</a>
                                        @else
                                            {{ $row['name'] }}
                                        @endif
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
        {{ __('Created counts tickets opened in the period. Resolved, average and median count tickets resolved in the period. Open now is the live queue, regardless of when the ticket was opened.') }}
    </p>
</x-app-layout>
