<x-app-layout>
    <x-slot name="title">{{ __('Analytics') }}</x-slot>

    @php
        $toneBg = [
            'blue' => 'bg-blue-500',
            'amber' => 'bg-amber-500',
            'indigo' => 'bg-indigo-500',
            'emerald' => 'bg-emerald-500',
            'slate' => 'bg-slate-400',
            'orange' => 'bg-orange-500',
            'red' => 'bg-red-500',
        ];

        $formatMinutes = function (?int $minutes): string {
            if ($minutes === null) {
                return '—';
            }

            if ($minutes < 60) {
                return $minutes.'m';
            }

            $hours = intdiv($minutes, 60);

            return $hours >= 24
                ? intdiv($hours, 24).'d '.($hours % 24).'h'
                : $hours.'h '.($minutes % 60).'m';
        };

        $totalTickets = max(1, $totals['tickets']);
        $maxDepartment = max(1, (int) ($departments->max('tickets_count') ?? 0));
        $maxPriority = max(1, (int) collect($priorities)->max(fn ($priority) => $priorityCounts[$priority->value] ?? 0));
    @endphp

    <x-page-header
        :title="__('Analytics')"
        :description="__('How the desk is performing: volume, response times and where the work sits.')"
        :eyebrow="__('Administration')"
    >
        <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="chart" class="h-4 w-4 text-slate-400" />
            {{ $periodStart }} – {{ $periodEnd }}
        </span>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card :label="__('Total tickets')" :value="$totals['tickets']" :hint="__('All time')" icon="inbox" tone="indigo" />
        <x-stat-card :label="__('Open now')" :value="$totals['open']" :hint="__('Awaiting a fix')" icon="ticket" tone="blue" />
        <x-stat-card :label="__('Avg. first response')" :value="$formatMinutes($averages['first_response'])" :hint="__('Created to first reply')" icon="clock" tone="amber" />
        <x-stat-card :label="__('Avg. resolution')" :value="$formatMinutes($averages['resolution'])" :hint="__('Created to resolved')" icon="check" tone="emerald" />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <x-panel :title="__('Volume over the last 14 days')" :description="__('Created versus resolved')" class="lg:col-span-2">
            <div class="flex items-end gap-1.5 sm:gap-2" style="height: 180px">
                @foreach ($series as $row)
                    <div class="flex h-full flex-1 flex-col justify-end gap-1">
                        <div class="flex flex-1 items-end gap-0.5">
                            <div
                                class="w-full rounded-t bg-indigo-500/80"
                                style="height: {{ max(2, round($row['created'] / $maxSeries * 100)) }}%"
                                title="{{ __(':count created', ['count' => $row['created']]) }}"
                            ></div>
                            <div
                                class="w-full rounded-t bg-emerald-500/70"
                                style="height: {{ max(2, round($row['resolved'] / $maxSeries * 100)) }}%"
                                title="{{ __(':count resolved', ['count' => $row['resolved']]) }}"
                            ></div>
                        </div>

                        <p class="truncate text-center text-[9px] text-slate-400 dark:text-slate-500">{{ $row['label'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-3 flex items-center gap-4 border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-indigo-500"></span>{{ __('Created') }}</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-emerald-500"></span>{{ __('Resolved') }}</span>
            </div>
        </x-panel>

        <x-panel :title="__('SLA health')" :description="__('Tickets resolved within their due date')">
            @if ($averages['sla'] === null)
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('No tickets with a due date have been resolved yet.') }}</p>
            @else
                <p class="text-3xl font-semibold tabular-nums text-slate-900 dark:text-white">{{ $averages['sla'] }}%</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ trans_choice(':count resolved ticket measured|:count resolved tickets measured', $averages['sla_sample']) }}
                </p>

                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                    <div
                        class="h-full rounded-full {{ $averages['sla'] >= 90 ? 'bg-emerald-500' : ($averages['sla'] >= 70 ? 'bg-amber-500' : 'bg-rose-500') }}"
                        style="width: {{ $averages['sla'] }}%"
                    ></div>
                </div>
            @endif

            <dl class="mt-4 space-y-2 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Unassigned, open') }}</dt>
                    <dd class="font-semibold tabular-nums text-slate-800 dark:text-slate-200">{{ $totals['unassigned'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Resolved') }}</dt>
                    <dd class="font-semibold tabular-nums text-slate-800 dark:text-slate-200">{{ $totals['resolved'] }}</dd>
                </div>

                <p class="pt-2 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-400 dark:text-slate-500">
                    {{ __('Active tickets by SLA state') }}
                </p>

                @foreach ($slaStates as $state)
                    <div class="flex items-center justify-between gap-3">
                        <dt><x-sla-badge :state="$state" /></dt>
                        <dd class="font-semibold tabular-nums text-slate-800 dark:text-slate-200">{{ $slaCounts[$state->value] ?? 0 }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-panel>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <x-panel :title="__('By status')">
            <ul class="space-y-3">
                @foreach ($statuses as $status)
                    @php
                        $count = $statusCounts[$status->value] ?? 0;
                        $percent = round($count / $totalTickets * 100);
                    @endphp

                    <li>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-slate-600 dark:text-slate-300">{{ $status->label() }}</span>
                            <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $count }}</span>
                        </div>

                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full {{ $toneBg[$status->tone()] ?? 'bg-slate-400' }}" style="width: {{ max($percent, $count > 0 ? 3 : 0) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>

        <x-panel :title="__('By priority')">
            <ul class="space-y-3">
                @foreach ($priorities as $priority)
                    @php $count = $priorityCounts[$priority->value] ?? 0; @endphp

                    <li>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-slate-600 dark:text-slate-300">{{ $priority->label() }}</span>
                            <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $count }}</span>
                        </div>

                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full {{ $toneBg[$priority->tone()] ?? 'bg-slate-400' }}" style="width: {{ max(3, round($count / $maxPriority * 100)) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>

        <x-panel :title="__('By department')">
            <ul class="space-y-3">
                @foreach ($departments as $department)
                    <li>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="truncate font-medium text-slate-600 dark:text-slate-300">{{ $department->name }}</span>
                            <span class="shrink-0 tabular-nums text-slate-500 dark:text-slate-400">{{ $department->tickets_count }}</span>
                        </div>

                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full bg-indigo-500" style="width: {{ max(3, round($department->tickets_count / $maxDepartment * 100)) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    </div>

    <div class="mt-4">
        <x-panel :title="__('Agent performance')" :description="__('Open workload and resolved volume per agent')" :padded="false">
            @if ($agents->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No assignments yet')" :description="__('Assign tickets to agents to see their workload here.')" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Agent') }}</th>
                                <th class="px-5 py-2.5 text-center">{{ __('Active') }}</th>
                                <th class="px-5 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('Total assigned') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($agents as $agent)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3">
                                        <span class="flex items-center gap-2">
                                            <x-avatar :user="$agent" size="sm" />
                                            <span class="min-w-0">
                                                <a href="{{ route('users.show', $agent) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">
                                                    {{ $agent->name }}
                                                </a>
                                                <span class="block truncate text-[11px] text-slate-400 dark:text-slate-500">{{ $agent->roleLabel() }}</span>
                                            </span>
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $agent->active_count }}</td>
                                    <td class="px-5 py-3 text-center text-xs tabular-nums text-emerald-600 dark:text-emerald-400">{{ $agent->resolved_count }}</td>
                                    <td class="px-5 py-3 text-end text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $agent->assigned_total }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>
    </div>
</x-app-layout>
