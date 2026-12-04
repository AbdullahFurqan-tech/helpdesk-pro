<x-app-layout>
    <x-slot name="title">Tickets</x-slot>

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
    <form method="GET" action="{{ route('tickets.index') }}" class="mb-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03] dark:border-slate-800 dark:bg-slate-900">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <label class="lg:col-span-2">
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    {{ __('Search') }}
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="{{ __('Reference, subject or text…') }}"
                    class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                >
            </label>

            <label>
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    {{ __('Status') }}
                </span>
                <select name="status" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                    <option value="">{{ __('Any status') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    {{ __('Priority') }}
                </span>
                <select name="priority" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                    <option value="">{{ __('Any priority') }}</option>
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>
                            {{ $priority->label() }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    {{ __('Department') }}
                </span>
                <select name="department" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                    <option value="">{{ __('Any department') }}</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) ($filters['department'] ?? '') === (string) $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    {{ __('Assignee') }}
                </span>
                <select name="assignee" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                    <option value="">{{ __('Anyone') }}</option>
                    <option value="me" @selected(($filters['assignee'] ?? '') === 'me')>{{ __('Assigned to me') }}</option>
                    <option value="unassigned" @selected(($filters['assignee'] ?? '') === 'unassigned')>{{ __('Unassigned') }}</option>
                </select>
            </label>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-slate-800">
            <label class="flex items-center gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Sort') }}</span>
                <select name="sort" class="h-8 rounded-lg border-slate-200 bg-slate-50/60 py-0 text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                    <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('Newest first') }}</option>
                    <option value="updated" @selected(($filters['sort'] ?? '') === 'updated')>{{ __('Recently updated') }}</option>
                    <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>{{ __('Oldest first') }}</option>
                    <option value="priority" @selected(($filters['sort'] ?? '') === 'priority')>{{ __('Highest priority') }}</option>
                </select>
            </label>

            <div class="flex items-center gap-2">
                @if (! empty($filters))
                    <a href="{{ route('tickets.index') }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
                        {{ __('Reset') }}
                    </a>
                @endif

                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
                >
                    <x-nav-icon name="funnel" class="h-3.5 w-3.5" />
                    {{ __('Apply filters') }}
                </button>
            </div>
        </div>
    </form>

    <x-panel :padded="false">
        @if ($tickets->isEmpty())
            <div class="p-5">
                <x-empty-state
                    :title="__('No tickets match these filters')"
                    :description="__('Try clearing the filters, or a different search term.')"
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
                            <th class="px-5 py-2.5">{{ __('Assignee') }}</th>
                            <th class="px-5 py-2.5 text-end">{{ __('Updated') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($tickets as $ticket)
                            <tr class="group transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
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
                    <li>
                        <a href="{{ route('tickets.show', $ticket) }}" class="block px-4 py-4 transition active:bg-slate-50 dark:active:bg-slate-800/50">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->reference }}</span>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->updated_at->diffForHumans() }}</span>
                            </div>

                            <p class="mt-1 text-sm font-medium text-slate-900 dark:text-white">{{ $ticket->subject }}</p>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <x-status-badge :status="$ticket->status" />
                                <x-priority-badge :priority="$ticket->priority" />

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

    @if ($tickets->hasPages())
        <div class="mt-4">
            {{ $tickets->links() }}
        </div>
    @endif
</x-app-layout>
