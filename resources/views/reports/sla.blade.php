<x-app-layout>
    <x-slot name="title">{{ __('SLA compliance') }}</x-slot>

    @php
        $overall = $report['overall'];
        $active = $report['active'];
        $activeTotal = array_sum($active);

        $complianceTone = fn (?int $value): string => $value === null
            ? 'text-slate-400'
            : ($value >= 90
                ? 'text-emerald-600 dark:text-emerald-400'
                : ($value >= 70 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400'));
    @endphp

    <x-page-header
        :title="__('SLA compliance')"
        :description="__('Whether resolved tickets met their deadline, and how the active queue is tracking right now.')"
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
        <x-stat-card
            :label="__('Compliance')"
            :value="$overall['compliance'] === null ? '—' : $overall['compliance'].'%'"
            :hint="__('Resolved inside the due date')"
            icon="shield"
            tone="emerald"
        />
        <x-stat-card
            :label="__('Resolved on time')"
            :value="$overall['on_time']"
            :hint="trans_choice(':count measured ticket|:count measured tickets', $overall['measured'])"
            icon="check"
            tone="blue"
        />
        <x-stat-card
            :label="__('Breached when resolved')"
            :value="$report['breached_resolved']"
            :hint="__('Closed after the deadline')"
            icon="alert"
            tone="rose"
        />
        <x-stat-card
            :label="__('Escalated')"
            :value="$report['escalated']"
            :hint="__('Automatic escalations in the period')"
            icon="flag"
            tone="amber"
        />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <x-panel :title="__('Active queue by state')" :description="__('Live snapshot written by the five-minute check')">
            @if ($activeTotal === 0)
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('No active tickets to track.') }}</p>
            @else
                <ul class="space-y-3">
                    @foreach (\App\Enums\SlaStatus::cases() as $state)
                        @php
                            $count = $active[$state->value];
                            $percent = round($count / $activeTotal * 100);
                        @endphp

                        <li>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <x-sla-badge :state="$state" />
                                <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $count }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full bg-indigo-500" style="width: {{ max($percent, $count > 0 ? 4 : 0) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-4 border-t border-slate-100 pt-3 text-[11px] text-slate-400 dark:border-slate-800 dark:text-slate-500">
                    {{ __('Also shown on the dashboard and in the ticket queue filter.') }}
                </p>
            @endif
        </x-panel>

        <x-panel :title="__('Compliance by priority')" class="lg:col-span-2" :padded="false">
            @if ($report['by_priority']->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('Nothing resolved yet')" :description="__('Resolve tickets in this period to measure compliance.')" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Priority') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('On time') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('Compliance') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($report['by_priority'] as $row)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3"><x-priority-badge :priority="$row['priority']" /></td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['resolved'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['on_time'] }}/{{ $row['measured'] }}</td>
                                    <td class="px-5 py-3 text-end text-xs font-semibold tabular-nums {{ $complianceTone($row['compliance']) }}">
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

    <div class="mt-4">
        <x-panel :title="__('Compliance by department')" :padded="false">
            @if ($report['by_department']->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('Nothing resolved yet')" :description="__('Resolve tickets in this period to measure compliance.')" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Department') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('On time') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Avg. resolution') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('Compliance') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($report['by_department'] as $row)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3 text-sm font-medium text-slate-900 dark:text-white">{{ $row['name'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['resolved'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['on_time'] }}/{{ $row['measured'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ \App\Support\ReportMetrics::duration($row['avg']) }}</td>
                                    <td class="px-5 py-3 text-end text-xs font-semibold tabular-nums {{ $complianceTone($row['compliance']) }}">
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
</x-app-layout>
