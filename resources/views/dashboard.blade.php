<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    @php
        $avgLabel = \App\Support\ReportMetrics::duration($avgFirstResponse);

        $barTones = [
            'blue' => 'bg-blue-500',
            'amber' => 'bg-amber-500',
            'indigo' => 'bg-indigo-500',
            'emerald' => 'bg-emerald-500',
            'slate' => 'bg-slate-400',
            'orange' => 'bg-orange-500',
            'red' => 'bg-red-500',
        ];
    @endphp

    <x-page-header
        :title="__('Welcome back, :name', ['name' => auth()->user()->name])"
        :description="__('Live figures from the support desk, refreshed on every visit.')"
        :eyebrow="__('Overview')"
    >
        <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="clock" class="h-4 w-4 text-slate-400" />
            {{ now()->format('l, F j, Y') }}
        </span>

        <a
            href="{{ route('tickets.index') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
        >
            {{ __('View all tickets') }}
            <x-nav-icon name="chevron-right" class="h-4 w-4" />
        </a>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            :label="__('Total tickets')"
            :value="$totals['total']"
            :hint="__('Every ticket on the desk')"
            icon="ticket"
            tone="indigo"
            :href="route('tickets.index')"
        />

        <x-stat-card
            :label="__('Open')"
            :value="$totals['open']"
            :hint="__('Waiting for a first reply')"
            icon="inbox"
            tone="blue"
            :href="route('tickets.index', ['status' => \App\Enums\TicketStatus::Open->value])"
        />

        <x-stat-card
            :label="__('Pending')"
            :value="$totals['pending']"
            :hint="__('Waiting on the customer')"
            icon="clock"
            tone="amber"
            :href="route('tickets.index', ['status' => \App\Enums\TicketStatus::Pending->value])"
        />

        <x-stat-card
            :label="__('Resolved')"
            :value="$totals['resolved']"
            :hint="__('Settled and awaiting closure')"
            icon="check"
            tone="emerald"
            :href="route('tickets.index', ['status' => \App\Enums\TicketStatus::Resolved->value])"
        />
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => __('In progress'), 'value' => $totals['in_progress'], 'hint' => __('Being worked by an agent'), 'icon' => 'sparkles'],
            ['label' => __('Unassigned'), 'value' => $totals['unassigned'], 'hint' => __('Active, nobody assigned'), 'icon' => 'user'],
            ['label' => __('Overdue'), 'value' => $overdue, 'hint' => __('Past the resolution deadline'), 'icon' => 'alert'],
            ['label' => __('Avg. first response'), 'value' => $avgLabel, 'hint' => __('Across answered tickets'), 'icon' => 'clock'],
        ] as $counter)
            <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <x-nav-icon :name="$counter['icon']" class="h-4 w-4" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900 tabular-nums dark:text-white">{{ $counter['value'] }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $counter['hint'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <x-panel
            :title="__('Tickets created over time')"
            :description="__('Created versus resolved, :start – :end', ['start' => $periodStart, 'end' => $periodEnd])"
            class="lg:col-span-2"
        >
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

        <x-panel :title="__('SLA breaches')" :description="__('Active tickets against their deadlines')">
            <p class="text-3xl font-semibold tabular-nums text-rose-600 dark:text-rose-400">{{ $slaCounts[\App\Enums\SlaStatus::Breached->value] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('active tickets past a deadline') }}</p>

            <ul class="mt-4 space-y-2.5">
                @foreach (\App\Enums\SlaStatus::cases() as $state)
                    @php
                        $count = $slaCounts[$state->value];
                        $percent = $slaTotal > 0 ? round($count / $slaTotal * 100) : 0;
                    @endphp

                    <li>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <x-sla-badge :state="$state" />
                            <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $count }}</span>
                        </div>

                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full {{ $barTones[$state->tone()] ?? 'bg-slate-400' }}" style="width: {{ max($percent, $count > 0 ? 4 : 0) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <dl class="mt-4 space-y-2 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Escalated in the last 14 days') }}</dt>
                    <dd class="font-semibold tabular-nums text-slate-800 dark:text-slate-200">{{ $escalated }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Active tickets tracked') }}</dt>
                    <dd class="font-semibold tabular-nums text-slate-800 dark:text-slate-200">{{ $slaTotal }}</dd>
                </div>
            </dl>
        </x-panel>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <x-panel :title="__('Tickets by status')" :description="__('Every ticket on the desk')">
            <ul class="space-y-3">
                @foreach (\App\Enums\TicketStatus::cases() as $status)
                    @php
                        $count = $statusCounts[$status->value];
                        $percent = $totals['total'] > 0 ? round($count / $totals['total'] * 100) : 0;
                    @endphp

                    <li>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-slate-600 dark:text-slate-300">{{ $status->label() }}</span>
                            <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $count }}</span>
                        </div>

                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full {{ $barTones[$status->tone()] ?? 'bg-slate-400' }}" style="width: {{ max($percent, $count > 0 ? 4 : 0) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>

        <x-panel :title="__('Tickets by priority')" :description="__('How urgent the work is')">
            @php $maxPriority = max(1, max($priorityCounts)); @endphp

            <ul class="space-y-3">
                @foreach (\App\Enums\TicketPriority::cases() as $priority)
                    @php $count = $priorityCounts[$priority->value]; @endphp

                    <li>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-slate-600 dark:text-slate-300">{{ $priority->label() }}</span>
                            <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $count }}</span>
                        </div>

                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full {{ $barTones[$priority->tone()] ?? 'bg-slate-400' }}" style="width: {{ max(3, round($count / $maxPriority * 100)) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>

        <x-panel :title="__('Tickets by department')" :description="__('Where the requests land')">
            @php $maxDepartment = max(1, (int) $departmentCounts->max('total')); @endphp

            @if ($departmentCounts->isEmpty())
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('No departments yet.') }}</p>
            @else
                <ul class="space-y-3">
                    @foreach ($departmentCounts as $department)
                        <li>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="truncate font-medium text-slate-600 dark:text-slate-300">{{ $department['name'] }}</span>
                                <span class="shrink-0 tabular-nums text-slate-500 dark:text-slate-400">{{ $department['total'] }}</span>
                            </div>

                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full bg-indigo-500" style="width: {{ max(3, round($department['total'] / $maxDepartment * 100)) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <x-panel
            :title="__('Agent performance')"
            :description="__('Workload and throughput over the last 14 days')"
            class="lg:col-span-2"
            :padded="false"
        >
            <x-slot name="actions">
                @if ($canManage)
                    <a href="{{ route('reports.agents') }}" class="text-xs font-semibold text-indigo-600 transition hover:text-indigo-500 dark:text-indigo-400">
                        {{ __('Full report') }}
                    </a>
                @endif
            </x-slot>

            @if ($agents->isEmpty())
                <div class="p-5">
                    <x-empty-state
                        :title="__('No assignments yet')"
                        :description="__('Assign tickets to agents to see their workload here.')"
                    />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Agent') }}</th>
                                <th class="px-5 py-2.5 text-center">{{ __('Open') }}</th>
                                <th class="px-5 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('Avg. resolution') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($agents as $agent)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3">
                                        <span class="flex items-center gap-2">
                                            <x-avatar :user="$agent['user']" size="sm" />
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm font-medium text-slate-900 dark:text-white">{{ $agent['name'] }}</span>
                                                <span class="block truncate text-[11px] text-slate-400 dark:text-slate-500">{{ $agent['user']->roleLabel() }}</span>
                                            </span>
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $agent['open'] }}</td>
                                    <td class="px-5 py-3 text-center text-xs tabular-nums text-emerald-600 dark:text-emerald-400">{{ $agent['resolved'] }}</td>
                                    <td class="px-5 py-3 text-end text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ \App\Support\ReportMetrics::duration($agent['avg']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>

        <x-panel :title="__('Recent tickets')" :description="__('The latest arrivals')" :padded="false">
            <x-slot name="actions">
                <a href="{{ route('tickets.index') }}" class="text-xs font-semibold text-indigo-600 transition hover:text-indigo-500 dark:text-indigo-400">
                    {{ __('View all') }}
                </a>
            </x-slot>

            @if ($recent->isEmpty())
                <div class="p-5">
                    <x-empty-state
                        :title="__('No tickets yet')"
                        :description="__('Tickets will appear here as soon as they are opened.')"
                    />
                </div>
            @else
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($recent as $ticket)
                        <li>
                            <a
                                href="{{ route('tickets.show', $ticket) }}"
                                class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50 dark:hover:bg-slate-800/50"
                            >
                                <x-avatar :user="$ticket->requester" size="sm" />

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $ticket->subject }}</p>
                                    <p class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $ticket->reference }} &middot; {{ $ticket->requester?->name }} &middot; {{ $ticket->created_at->diffForHumans() }}
                                    </p>
                                </div>

                                <x-priority-badge :priority="$ticket->priority" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
</x-app-layout>
