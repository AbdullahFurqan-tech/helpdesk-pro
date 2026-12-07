<x-app-layout>
    <x-slot name="title">{{ $user->name }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
            <x-nav-icon name="arrow-left" class="h-3.5 w-3.5" />
            {{ __('Back to users') }}
        </a>
    </div>

    <x-page-header
        :title="$user->name"
        :description="$user->email"
        :eyebrow="$user->roleLabel()"
    >
        @if (auth()->user()->hasPermission('users.manage'))
            <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500">
                {{ __('Edit account') }}
            </a>
        @endif
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="grid gap-3 sm:grid-cols-4">
                @foreach ([
                    ['label' => __('Opened'), 'value' => $stats['opened']],
                    ['label' => __('Open now'), 'value' => $stats['open']],
                    ['label' => __('Resolved'), 'value' => $stats['resolved']],
                    ['label' => __('Avg. first reply'), 'value' => $stats['avg_first_response'] === null ? '—' : $stats['avg_first_response'].'m'],
                ] as $card)
                    <div class="rounded-xl border border-slate-200/80 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ $card['label'] }}</p>
                        <p class="mt-1 text-xl font-semibold tabular-nums text-slate-900 dark:text-white">{{ $card['value'] }}</p>
                    </div>
                @endforeach
            </div>

            <x-panel :title="__('Ticket history')" :description="__('The most recent requests from this account')" :padded="false">
                @if ($tickets->isEmpty())
                    <div class="p-5">
                        <x-empty-state :title="__('No tickets yet')" :description="__('This person has not opened a ticket.')" />
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($tickets as $ticket)
                            <li>
                                <a href="{{ route('tickets.show', $ticket) }}" class="flex items-start gap-3 px-5 py-3.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->reference }}</span>
                                            <x-status-badge :status="$ticket->status" />
                                            <x-priority-badge :priority="$ticket->priority" />
                                        </div>

                                        <p class="mt-1 truncate text-sm font-medium text-slate-900 dark:text-white">{{ $ticket->subject }}</p>

                                        <p class="mt-0.5 truncate text-[11px] text-slate-400 dark:text-slate-500">
                                            {{ $ticket->department?->name ?? __('No department') }}
                                            @if ($ticket->agent)
                                                &middot; {{ __('handled by :name', ['name' => $ticket->agent->name]) }}
                                            @endif
                                            &middot; {{ $ticket->created_at->diffForHumans() }}
                                        </p>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel :title="__('Recent replies')" :padded="false">
                @if ($replies->isEmpty())
                    <div class="p-5">
                        <x-empty-state :title="__('No replies yet')" :description="__('Replies from this account will show up here.')" />
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($replies as $reply)
                            <li class="px-5 py-3">
                                <div class="flex items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500">
                                    <a href="{{ route('tickets.show', $reply->ticket_id) }}" class="font-mono text-indigo-600 hover:underline dark:text-indigo-300">
                                        {{ $reply->ticket?->reference }}
                                    </a>
                                    <span>&middot;</span>
                                    <span>{{ $reply->created_at->diffForHumans() }}</span>
                                    @if ($reply->is_internal)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                            {{ __('Internal') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 line-clamp-3 whitespace-pre-line text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $reply->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="space-y-4">
            <x-panel :title="__('Profile')">
                <div class="flex items-center gap-3">
                    <x-avatar :user="$user" size="lg" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $user->job_title ?? $user->roleLabel() }}</p>
                    </div>
                </div>

                <dl class="mt-4 space-y-3 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Email') }}</dt>
                        <dd class="truncate font-medium text-slate-800 dark:text-slate-200">{{ $user->email }}</dd>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Role') }}</dt>
                        <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $user->roleLabel() }}</dd>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Department') }}</dt>
                        <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $user->department?->name ?? '—' }}</dd>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Joined') }}</dt>
                        <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $user->created_at->format('M j, Y') }}</dd>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Status') }}</dt>
                        <dd class="font-medium {{ $user->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                            {{ $user->is_active ? __('Active') : __('Deactivated') }}
                        </dd>
                    </div>
                </dl>
            </x-panel>

            <x-panel :title="__('Jump to')">
                <div class="space-y-2 text-xs">
                    <a href="{{ route('tickets.index', ['q' => $user->email]) }}" class="block rounded-lg border border-slate-200 px-3 py-2 font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        {{ __('Search this profile in the queue') }}
                    </a>
                    <a href="{{ route('tickets.create') }}" class="block rounded-lg border border-slate-200 px-3 py-2 font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        {{ __('Open a ticket for them') }}
                    </a>
                </div>
            </x-panel>
        </div>
    </div>
</x-app-layout>
