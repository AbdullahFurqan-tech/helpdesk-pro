<div>
    <x-page-header
        :title="__('Tickets')"
        :description="$canManage
            ? __('Every request across the desk, with the filters agents reach for most.')
            : __('Every request you have submitted and where it currently stands.')"
        :eyebrow="__('Workspace')"
    >
        <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="inbox" class="h-4 w-4 text-slate-400" />
            {{ trans_choice(':count ticket|:count tickets', $tickets->total()) }}
        </span>

        <a
            href="{{ route('tickets.create') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500"
        >
            <x-nav-icon name="plus" class="h-4 w-4" />
            {{ __('New ticket') }}
        </a>
    </x-page-header>

    {{-- Filters --}}
    <div class="mb-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03] dark:border-slate-800 dark:bg-slate-900">
        <livewire:tickets.ticket-search />

        <livewire:tickets.ticket-filters />
    </div>

    <div wire:loading.class="opacity-60" wire:target="search,status,priority,department,assignee,sla,sort,gotoPage,previousPage,nextPage" class="transition-opacity">
        <x-panel :padded="false">
            @if ($tickets->isEmpty())
                <div class="p-5">
                    <x-empty-state
                        :title="__('No tickets match these filters')"
                        :description="$hasFilters
                            ? __('Try clearing the filters, or a different search term.')
                            : __('Tickets will appear here as soon as one is opened.')"
                    />
                </div>
            @else
                {{-- Table (md and up) --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Ticket') }}</th>
                                <th class="px-5 py-2.5">{{ __('Requester') }}</th>
                                <th class="px-5 py-2.5">{{ __('Status') }}</th>
                                <th class="px-5 py-2.5">{{ __('Priority') }}</th>
                                <th class="px-5 py-2.5">{{ __('SLA') }}</th>
                                <th class="px-5 py-2.5">{{ __('Assignee') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('Updated') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($tickets as $ticket)
                                <tr wire:key="ticket-row-{{ $ticket->id }}" class="group transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="max-w-md px-5 py-3">
                                        <a href="{{ route('tickets.show', $ticket) }}" class="block">
                                            <span class="flex items-center gap-2">
                                                <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->reference }}</span>

                                                @if ($ticket->isOverdue())
                                                    <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                                                        {{ __('Overdue') }}
                                                    </span>
                                                @endif
                                            </span>

                                            <span class="mt-0.5 block truncate text-sm font-medium text-slate-900 group-hover:text-indigo-600 dark:text-white dark:group-hover:text-indigo-300">
                                                {{ $ticket->subject }}
                                            </span>

                                            <span class="mt-0.5 block truncate text-[11px] text-slate-400 dark:text-slate-500">
                                                {{ $ticket->department?->name ?? __('No department') }}
                                                @if ($ticket->category)
                                                    &middot; {{ $ticket->category->name }}
                                                @endif
                                            </span>
                                        </a>
                                    </td>

                                    <td class="px-5 py-3">
                                        <span class="flex items-center gap-2">
                                            <x-avatar :user="$ticket->requester" size="sm" />
                                            <span class="min-w-0">
                                                <span class="block truncate text-xs font-medium text-slate-700 dark:text-slate-200">{{ $ticket->requester?->name }}</span>
                                                <span class="block truncate text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->requester?->email }}</span>
                                            </span>
                                        </span>
                                    </td>

                                    <td class="px-5 py-3">
                                        <x-status-badge :status="$ticket->status" />
                                    </td>

                                    <td class="px-5 py-3">
                                        <x-priority-badge :priority="$ticket->priority" />
                                    </td>

                                    <td class="px-5 py-3">
                                        <x-sla-badge :state="$ticket->sla_status" />
                                    </td>

                                    <td class="px-5 py-3">
                                        @if ($ticket->agent)
                                            <span class="flex items-center gap-2">
                                                <x-avatar :user="$ticket->agent" size="xs" />
                                                <span class="truncate text-xs text-slate-600 dark:text-slate-300">{{ $ticket->agent->name }}</span>
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400 dark:text-slate-500">{{ __('Unassigned') }}</span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-3 text-end text-xs text-slate-500 dark:text-slate-400">
                                        {{ $ticket->updated_at->diffForHumans() }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Cards (mobile) --}}
                <ul class="divide-y divide-slate-100 md:hidden dark:divide-slate-800">
                    @foreach ($tickets as $ticket)
                        <li wire:key="ticket-card-{{ $ticket->id }}">
                            <a href="{{ route('tickets.show', $ticket) }}" class="block px-4 py-4 transition active:bg-slate-50 dark:active:bg-slate-800/50">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->reference }}</span>
                                    <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->updated_at->diffForHumans() }}</span>
                                </div>

                                <p class="mt-1 text-sm font-medium text-slate-900 dark:text-white">{{ $ticket->subject }}</p>

                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <x-status-badge :status="$ticket->status" />
                                    <x-priority-badge :priority="$ticket->priority" />
                                    <x-sla-badge :state="$ticket->sla_status" />

                                    @if ($ticket->agent)
                                        <span class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                            <x-avatar :user="$ticket->agent" size="xs" />
                                            {{ $ticket->agent->name }}
                                        </span>
                                    @endif
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>

    @if ($tickets->hasPages())
        <div class="mt-4">
            {{ $tickets->links() }}
        </div>
    @endif
</div>
