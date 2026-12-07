<x-app-layout>
    <x-slot name="title">{{ __('Ticket volume') }}</x-slot>

    @php
        $created = $totals['total'];
        $resolvedInPeriod = $series->sum('resolved');
        $previousCreated = $previous['total'];
        $delta = $previousCreated > 0
            ? (int) round(($created - $previousCreated) / $previousCreated * 100)
            : null;
        $perDay = $range->days() > 0 ? round($created / $range->days(), 1) : 0;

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
        :title="__('Ticket volume')"
        :description="__('Intake, output and the balance between them for the selected period.')"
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
            :label="__('Tickets created')"
            :value="$created"
            :hint="$delta === null ? __('No previous period') : __(':value% vs previous period', ['value' => ($delta > 0 ? '+' : '').$delta])"
            icon="inbox"
            tone="indigo"
        />
        <x-stat-card :label="__('Resolved')" :value="$resolvedInPeriod" :hint="__('Closed during the period')" icon="check" tone="emerald" />
        <x-stat-card
            :label="__('Net change')"
            :value="($created - $resolvedInPeriod > 0 ? '+' : '').($created - $resolvedInPeriod)"
            :hint="__('Created minus resolved')"
            icon="chart"
            tone="blue"
        />
        <x-stat-card :label="__('Daily average')" :value="$perDay" :hint="__('Tickets opened per day')" icon="clock" tone="amber" />
    </div>

    <div class="mt-4">
        <x-panel :title="__('Created versus resolved')" :description="$range->label()">
            <div class="flex items-end gap-1 sm:gap-1.5" style="height: 220px">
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

                        @if ($range->days() <= 31)
                            <p class="truncate text-center text-[9px] text-slate-400 dark:text-slate-500">{{ $row['label'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-3 flex items-center gap-4 border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-indigo-500"></span>{{ __('Created') }}</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-emerald-500"></span>{{ __('Resolved') }}</span>
            </div>
        </x-panel>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <x-panel :title="__('By status')" :description="__('Tickets created in the period')">
            <ul class="space-y-3">
                @foreach (\App\Enums\TicketStatus::cases() as $status)
                    @php
                        $count = $statusCounts[$status->value];
                        $percent = $created > 0 ? round($count / $created * 100) : 0;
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

        <x-panel :title="__('By priority')" :description="__('Tickets created in the period')">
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

        <x-panel :title="__('By department')" :description="__('Tickets created in the period')">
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
</x-app-layout>
