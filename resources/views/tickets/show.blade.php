<x-app-layout>
    <x-slot name="title">{{ $ticket->reference }}</x-slot>

    <div class="mb-4">
        <a
            href="{{ route('tickets.index') }}"
            class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
        >
            <x-nav-icon name="arrow-left" class="h-3.5 w-3.5" />
            {{ __('Back to tickets') }}
        </a>
    </div>

    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-medium text-slate-400 dark:text-slate-500">{{ $ticket->reference }}</span>

                <livewire:tickets.ticket-details :ticket="$ticket" :can-view-requester="$canViewRequester" variant="header" />
            </div>

            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">
                {{ $ticket->subject }}
            </h1>

            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Opened :time by :name', ['time' => $ticket->created_at->diffForHumans(), 'name' => $ticket->requester?->name ?? __('a deleted user')]) }}

            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            @if ($ticket->isClosed())
                @can('reopen', $ticket)
                <form method="POST" action="{{ route('tickets.reopen', $ticket) }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <x-nav-icon name="arrow-left" class="h-4 w-4" />
                        {{ __('Reopen ticket') }}
                    </button>
                </form>
                @endcan
            @else
                @can('close', $ticket)
                <form method="POST" action="{{ route('tickets.close', $ticket) }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        <x-nav-icon name="check" class="h-4 w-4" />
                        {{ __('Close ticket') }}
                    </button>
                </form>
                @endcan
            @endif
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Conversation: original request, replies, internal notes and attachments --}}
        <div class="space-y-4 lg:col-span-2">
            <livewire:tickets.ticket-conversation :ticket="$ticket" />
        </div>
        {{-- Details --}}
        <div class="space-y-4">
            <livewire:tickets.ticket-details :ticket="$ticket" :can-view-requester="$canViewRequester" variant="card" />

            {{-- Both SLA clocks, the state they add up to and any escalation --}}
            <x-panel :title="__('SLA clocks')" :description="$slaRule?->name ?? __('Priority targets')">
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-500 dark:text-slate-400">{{ __('Overall') }}</span>
                        <x-sla-badge :state="$ticket->slaState()" />
                    </div>

                    <div class="grid grid-cols-2 gap-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Response') }}</p>
                            <p class="mt-1 font-medium text-slate-800 dark:text-slate-200">
                                {{ $ticket->response_due_at?->format('M j, H:i') ?? '—' }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">
                                {{ $ticket->first_response_at
                                    ? __('Answered :time', ['time' => $ticket->first_response_at->diffForHumans()])
                                    : ($ticket->response_due_at?->diffForHumans() ?? __('No deadline')) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Resolution') }}</p>
                            <p class="mt-1 font-medium text-slate-800 dark:text-slate-200">
                                {{ $ticket->due_at?->format('M j, H:i') ?? '—' }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">
                                {{ $ticket->resolved_at
                                    ? __('Resolved :time', ['time' => $ticket->resolved_at->diffForHumans()])
                                    : ($ticket->due_at?->diffForHumans() ?? __('No deadline')) }}
                            </p>
                        </div>
                    </div>

                    @if ($ticket->escalated_at)
                        <p class="border-t border-slate-100 pt-3 text-[11px] text-rose-600 dark:border-slate-800 dark:text-rose-400">
                            {{ __('Escalated automatically :time because a deadline was missed.', ['time' => $ticket->escalated_at->diffForHumans()]) }}
                        </p>
                    @endif
                </div>
            </x-panel>

            @if ($canManage)
                <livewire:tickets.ticket-status :ticket="$ticket" />

                @if ($canAssign)
                    <livewire:tickets.ticket-assignment :ticket="$ticket" />
                @endif

                <x-panel :title="__('Tags')" :description="__('Label the ticket for reporting and filtering.')">
                    <form method="POST" action="{{ route('tickets.tags', $ticket) }}" class="space-y-2">
                        @csrf
                        @method('PATCH')

                        <label for="tags" class="block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                            {{ __('Tags') }}
                        </label>

                        <input
                            id="tags"
                            type="text"
                            name="tags"
                            maxlength="255"
                            value="{{ $ticket->tags->pluck('name')->implode(', ') }}"
                            placeholder="{{ __('billing, escalation') }}"
                            class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                        >

                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ __('Comma separated. New tags are created automatically.') }}</p>

                        <button type="submit" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                            {{ __('Save tags') }}
                        </button>
                    </form>
                </x-panel>
            @endif

            @if ($requesterStats['opened'] > 1 || $agentStats)
                <x-panel :title="__('Context')">
                    <dl class="space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Requester history') }}</dt>
                            <dd class="font-medium text-slate-800 tabular-nums dark:text-slate-200">
                                {{ $requesterStats['opened'] }} {{ __('opened') }} · {{ $requesterStats['open'] }} {{ __('open') }}
                            </dd>
                        </div>

                        @if ($canViewRequester)
                            <div>
                                <a href="{{ route('users.show', $ticket->requester) }}" class="text-[11px] font-semibold text-indigo-600 hover:underline dark:text-indigo-300">
                                    {{ __('View full customer history') }} →
                                </a>
                            </div>
                        @endif

                        @if ($agentStats)
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Agent workload') }}</dt>
                                <dd class="font-medium text-slate-800 tabular-nums dark:text-slate-200">
                                    {{ $agentStats['active'] }} {{ __('active') }} · {{ $agentStats['resolved'] }} {{ __('closed') }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </x-panel>
            @endif

            <x-panel :title="__('Activity')" :padded="false">
                @php
                    $events = collect();

                    foreach ($ticket->statusHistories as $history) {
                        $events->push([
                            'at' => $history->created_at,
                            'label' => $history->from_status
                                ? __(':from → :to', ['from' => $history->from_status->label(), 'to' => $history->to_status->label()])
                                : __('Ticket created as :status', ['status' => $history->to_status->label()]),
                            'by' => $history->user?->name,
                            'note' => $history->note,
                        ]);
                    }

                    foreach ($ticket->assignments as $assignment) {
                        $events->push([
                            'at' => $assignment->created_at,
                            'label' => $assignment->user
                                ? __('Assigned to :name', ['name' => $assignment->user->name])
                                : __('Unassigned'),
                            'by' => $assignment->assignedBy?->name,
                            'note' => $assignment->note,
                        ]);
                    }

                    $events = $events->sortByDesc('at')->take(8);
                @endphp

                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($events as $event)
                        <li class="px-5 py-3">
                            <p class="text-xs font-medium text-slate-800 dark:text-slate-200">{{ $event['label'] }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">
                                {{ $event['at']->diffForHumans() }}
                                @if ($event['by'])
                                    &middot; {{ $event['by'] }}
                                @endif
                            </p>
                            @if ($event['note'])
                                <p class="mt-1 text-[11px] italic text-slate-500 dark:text-slate-400">{{ $event['note'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        </div>
    </div>
</x-app-layout>
