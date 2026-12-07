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
        {{-- Conversation --}}
        <div class="space-y-4 lg:col-span-2">
            <x-panel :title="__('Original request')">
                <div class="flex gap-3">
                    <x-avatar :user="$ticket->requester" size="lg" />

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline gap-2">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $ticket->requester?->name }}</p>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->created_at->format('M j, Y · H:i') }}</p>
                        </div>

                        <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $ticket->description }}</div>

                        @if ($ticket->attachments->whereNull('ticket_reply_id')->isNotEmpty())
                            <ul class="mt-3 space-y-1.5">
                                @foreach ($ticket->attachments->whereNull('ticket_reply_id') as $attachment)
                                    <li class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-700">
                                        <x-nav-icon name="paperclip" class="h-3.5 w-3.5 text-slate-400" />
                                        <a href="{{ route('tickets.attachments.download', [$ticket, $attachment]) }}" class="truncate font-medium text-indigo-600 hover:underline dark:text-indigo-300">
                                            {{ $attachment->file_name }}
                                        </a>
                                        <span class="ms-auto shrink-0 text-slate-400 dark:text-slate-500">{{ number_format($attachment->file_size / 1024) }} KB</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </x-panel>

            <x-panel :title="__('Conversation')" :description="trans_choice(':count reply|:count replies', $replies->count())" :padded="false">
                @if ($replies->isEmpty())
                    <div class="p-5">
                        <x-empty-state
                            icon="mail"
                            :title="__('No replies yet')"
                            :description="__('The conversation will appear here once someone responds.')"
                        />
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($replies as $reply)
                            @php $isStaff = $reply->author && $reply->author->canManageTickets(); @endphp

                            <li class="px-5 py-4 {{ $reply->is_internal ? 'bg-amber-50/60 dark:bg-amber-500/[0.06]' : '' }}">
                                <div class="flex gap-3">
                                    <x-avatar :user="$reply->author" size="md" />

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-slate-900 dark:text-white">
                                                {{ $reply->author?->name ?? __('Deleted user') }}
                                            </p>

                                            @if ($isStaff)
                                                <span class="rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                                    {{ __('Staff') }}
                                                </span>
                                            @endif

                                            @if ($reply->is_internal)
                                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                                    {{ __('Internal note') }}
                                                </span>
                                            @endif

                                            <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ $reply->created_at->format('M j, Y · H:i') }}</span>
                                        </div>

                                        <div class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $reply->body }}</div>

                                        @if ($reply->attachments->isNotEmpty())
                                            <ul class="mt-2 flex flex-wrap gap-1.5">
                                                @foreach ($reply->attachments as $attachment)
                                                    <li class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] dark:border-slate-700">
                                                        <x-nav-icon name="paperclip" class="h-3 w-3 text-slate-400" />
                                                        <a href="{{ route('tickets.attachments.download', [$ticket, $attachment]) }}" class="text-slate-600 hover:underline dark:text-slate-300">
                                                            {{ $attachment->file_name }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Reply composer --}}
                @if ($ticket->isClosed())
                    <div class="border-t border-slate-100 px-5 py-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        {{ __('This ticket is closed. Reopen it to continue the conversation.') }}
                    </div>
                @else
                    <form
                        method="POST"
                        action="{{ route('tickets.replies.store', $ticket) }}"
                        enctype="multipart/form-data"
                        class="space-y-3 border-t border-slate-100 bg-slate-50/50 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/30"
                    >
                        @csrf

                        <div class="flex items-center gap-2">
                            <x-avatar :user="auth()->user()" size="sm" />
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Add a reply') }}</p>
                        </div>

                        <textarea
                            name="body"
                            rows="4"
                            required
                            maxlength="5000"
                            placeholder="{{ $canManage ? __('Write a reply to the requester, or switch to an internal note.') : __('Add any detail that will help us solve this.') }}"
                            class="w-full rounded-lg border-slate-200 bg-white text-sm leading-relaxed text-slate-800 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >{{ old('body') }}</textarea>

                        @error('body')
                            <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400">
                                    <x-nav-icon name="paperclip" class="h-3.5 w-3.5" />
                                    <input
                                        type="file"
                                        name="attachments[]"
                                        multiple
                                        class="w-48 text-[11px] text-slate-500 file:me-2 file:rounded file:border-0 file:bg-slate-200 file:px-2 file:py-1 file:text-[11px] file:font-semibold dark:text-slate-400 dark:file:bg-slate-700 dark:file:text-slate-200"
                                    >
                                </label>

                                @if ($canInternal)
                                    <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-amber-200 bg-amber-50 px-2 py-1 text-[11px] font-medium text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                        <input type="checkbox" name="is_internal" value="1" class="rounded border-amber-300 text-amber-600 focus:ring-amber-500" @checked(old('is_internal'))>
                                        {{ __('Internal note (hidden from the requester)') }}
                                    </label>
                                @endif
                            </div>

                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500"
                            >
                                <x-nav-icon name="mail" class="h-3.5 w-3.5" />
                                {{ __('Send reply') }}
                            </button>
                        </div>
                    </form>
                @endif
            </x-panel>
        </div>

        {{-- Details --}}
        <div class="space-y-4">
            <livewire:tickets.ticket-details :ticket="$ticket" :can-view-requester="$canViewRequester" variant="card" />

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
                            class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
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
