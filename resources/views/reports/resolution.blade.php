<x-app-layout>
    <x-slot name="title">{{ __('Resolution time') }}</x-slot>

    @php
        $overall = $report['overall'];
        $format = fn (?int $minutes): string => \App\Support\ReportMetrics::duration($minutes);
    @endphp

    <x-page-header
        :title="__('Resolution time')"
        :description="__('How long it takes to close a ticket, from the moment it is opened.')"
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
        <x-stat-card :label="__('Average')" :value="$format($overall['avg'])" :hint="__('Mean time to resolve')" icon="clock" tone="indigo" />
        <x-stat-card :label="__('Median')" :value="$format($overall['median'])" :hint="__('Half resolved faster than this')" icon="chart" tone="blue" />
        <x-stat-card :label="__('Resolved')" :value="$overall['resolved']" :hint="__('Tickets closed in the period')" icon="check" tone="emerald" />
        <x-stat-card
            :label="__('Inside SLA')"
            :value="$overall['compliance'] === null ? '—' : $overall['compliance'].'%'"
            :hint="trans_choice(':count ticket measured|:count tickets measured', $overall['measured'])"
            icon="shield"
            tone="amber"
        />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <x-panel :title="__('By priority')" :padded="false">
            @if ($report['by_priority']->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('Nothing resolved yet')" :description="__('Tickets resolved in the period will appear here.')" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Priority') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Average') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Median') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('Inside SLA') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($report['by_priority'] as $row)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3">
                                        <x-priority-badge :priority="$row['priority']" />
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['resolved'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $format($row['avg']) }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $format($row['median']) }}</td>
                                    <td class="px-5 py-3 text-end text-xs font-semibold tabular-nums {{ $row['compliance'] === null ? 'text-slate-400' : ($row['compliance'] >= 90 ? 'text-emerald-600 dark:text-emerald-400' : ($row['compliance'] >= 70 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400')) }}">
                                        {{ $row['compliance'] === null ? '—' : $row['compliance'].'%' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>

        <x-panel :title="__('By department')" :padded="false">
            @if ($report['by_department']->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('Nothing resolved yet')" :description="__('Tickets resolved in the period will appear here.')" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Department') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Average') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Median') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('Inside SLA') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($report['by_department'] as $row)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3 text-sm font-medium text-slate-900 dark:text-white">{{ $row['name'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['resolved'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $format($row['avg']) }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $format($row['median']) }}</td>
                                    <td class="px-5 py-3 text-end text-xs font-semibold tabular-nums {{ $row['compliance'] === null ? 'text-slate-400' : ($row['compliance'] >= 90 ? 'text-emerald-600 dark:text-emerald-400' : ($row['compliance'] >= 70 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400')) }}">
                                        {{ $row['compliance'] === null ? '—' : $row['compliance'].'%' }}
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
        {{ __('Measured from ticket creation to the moment it was resolved. Tickets without a stored due date are left out of the SLA percentage.') }}
    </p>
</x-app-layout>
