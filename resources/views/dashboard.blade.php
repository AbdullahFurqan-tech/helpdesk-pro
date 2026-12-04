<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    @php
        $statuses = \App\Enums\TicketStatus::cases();

        $avgLabel = $avgFirstResponse === null
            ? '—'
            : ($avgFirstResponse >= 60
                ? intdiv($avgFirstResponse, 60).'h '.($avgFirstResponse % 60).'m'
                : $avgFirstResponse.'m');

        $barTones = [
            'blue' => 'bg-blue-500',
            'amber' => 'bg-amber-500',
            'indigo' => 'bg-indigo-500',
            'emerald' => 'bg-emerald-500',
            'slate' => 'bg-slate-400',
        ];
    @endphp

    <x-page-header
        :title="__('Welcome back, :name', ['name' => auth()->user()->name])"
        :description="__('Here is what is happening across the support desk today.')"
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
            :label="__('Open tickets')"
            :value="$statusCounts[\App\Enums\TicketStatus::Open->value]"
            :hint="__('Waiting for a first reply')"
            icon="inbox"
            tone="blue"
            :href="route('tickets.index', ['status' => \App\Enums\TicketStatus::Open->value])"
        />

        <x-stat-card
            :label="__('In progress')"
            :value="$statusCounts[\App\Enums\TicketStatus::InProgress->value]"
            :hint="__('Being worked by an agent')"
            icon="sparkles"
            tone="indigo"
            :href="route('tickets.index', ['status' => \App\Enums\TicketStatus::InProgress->value])"
        />

        <x-stat-card
            :label="__('Resolved (30d)')"
            :value="$resolvedLastMonth"
            :hint="__('Closed out in the last month')"
            icon="check"
            tone="emerald"
            :href="route('tickets.index', ['status' => \App\Enums\TicketStatus::Resolved->value, 'sort' => 'updated'])"
        />

        <x-stat-card
            :label="__('Avg. first response')"
            :value="$avgLabel"
            :hint="__('Across answered tickets')"
            icon="clock"
            tone="amber"
        />
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                <x-nav-icon name="alert" class="h-4 w-4" />
            </span>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900 tabular-nums dark:text-white">{{ $overdue }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('Past their due date') }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                <x-nav-icon name="user" class="h-4 w-4" />
            </span>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900 tabular-nums dark:text-white">{{ $unassigned }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('Unassigned in the queue') }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <x-nav-icon name="chart" class="h-4 w-4" />
            </span>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900 tabular-nums dark:text-white">{{ $statusTotal }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('Tickets in this workspace') }}</p>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <x-panel :title="__('Recent tickets')" :description="__('The latest activity in your queue')" class="lg:col-span-2" :padded="false">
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
                                class="flex items-start gap-3 px-5 py-3.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/50"
                            >
                                <x-avatar :user="$ticket->requester" size="md" class="mt-0.5" />

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[11px] font-medium text-slate-400 dark:text-slate-500">
                                            {{ $ticket->reference }}
                                        </span>
                                        <x-status-badge :status="$ticket->status" />
                                        <x-priority-badge :priority="$ticket->priority" />
                                    </div>

                                    <p class="mt-1 truncate text-sm font-medium text-slate-900 dark:text-white">
                                        {{ $ticket->subject }}
                                    </p>

                                    <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ $ticket->requester?->name }}
                                        @if ($ticket->department)
                                            &middot; {{ $ticket->department->name }}
                                        @endif
                                        &middot; {{ $ticket->created_at->diffForHumans() }}
                                    </p>
                                </div>

                                @if ($ticket->agent)
                                    <x-avatar :user="$ticket->agent" size="sm" class="mt-1" />
                                @else
                                    <span class="mt-1 hidden shrink-0 rounded-md border border-dashed border-slate-300 px-2 py-0.5 text-[11px] text-slate-400 sm:block dark:border-slate-700 dark:text-slate-500">
                                        {{ __('Unassigned') }}
                                    </span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>

        <div class="space-y-4">
            <x-panel :title="__('Queue by status')" :description="__('Distribution of all tickets')">
                <ul class="space-y-3">
                    @foreach ($statuses as $status)
                        @php
                            $count = $statusCounts[$status->value];
                            $percent = $statusTotal > 0 ? round($count / $statusTotal * 100) : 0;
                        @endphp

                        <li>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-slate-600 dark:text-slate-300">{{ $status->label() }}</span>
                                <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $count }}</span>
                            </div>

                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div
                                    class="h-full rounded-full {{ $barTones[$status->tone()] ?? 'bg-slate-400' }}"
                                    style="width: {{ max($percent, $count > 0 ? 4 : 0) }}%"
                                ></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-panel>

            @if ($canManage && $workload->isNotEmpty())
                <x-panel :title="__('Agent workload')" :description="__('Open tickets per agent')">
                    <ul class="space-y-3">
                        @foreach ($workload as $agent)
                            <li class="flex items-center gap-3">
                                <x-avatar :user="$agent" size="sm" />

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="truncate text-xs font-medium text-slate-700 dark:text-slate-200">{{ $agent->name }}</p>
                                        <p class="shrink-0 text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                                            {{ $agent->active_count }} {{ __('open') }}
                                        </p>
                                    </div>

                                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div
                                            class="h-full rounded-full bg-indigo-500"
                                            style="width: {{ max(4, round($agent->active_count / $maxLoad * 100)) }}%"
                                        ></div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
