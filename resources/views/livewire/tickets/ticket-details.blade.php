@if ($variant === 'header')
    <div class="flex flex-wrap items-center gap-2">
        <x-status-badge :status="$ticket->status" />
        <x-priority-badge :priority="$ticket->priority" />

        @if ($ticket->slaState() !== \App\Enums\SlaStatus::Normal)
            <x-sla-badge :state="$ticket->slaState()" />
        @endif

        @if ($ticket->isOverdue())
            <span class="rounded bg-rose-50 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                {{ __('Overdue') }}
            </span>
        @endif
    </div>
@else
    <x-panel :title="__('Details')">
        <dl class="space-y-3 text-xs">
            <div class="flex items-start justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Status') }}</dt>
                <dd><x-status-badge :status="$ticket->status" /></dd>
            </div>

            <div class="flex items-start justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Requester') }}</dt>
                <dd class="flex min-w-0 items-center gap-2 text-end">
                    <x-avatar :user="$ticket->requester" size="xs" />

                    @if ($canViewRequester && $ticket->requester)
                        <a href="{{ route('users.show', $ticket->requester) }}" class="truncate font-medium text-indigo-600 hover:underline dark:text-indigo-300">
                            {{ $ticket->requester->name }}
                        </a>
                    @else
                        <span class="truncate font-medium text-slate-800 dark:text-slate-200">{{ $ticket->requester?->name }}</span>
                    @endif
                </dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Assignee') }}</dt>
                <dd class="flex items-center gap-2">
                    @if ($ticket->agent)
                        <x-avatar :user="$ticket->agent" size="xs" />
                        <span class="font-medium text-slate-800 dark:text-slate-200">{{ $ticket->agent->name }}</span>
                    @else
                        <span class="text-slate-400 dark:text-slate-500">{{ __('Unassigned') }}</span>
                    @endif
                </dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Department') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $ticket->department?->name ?? '—' }}</dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Category') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $ticket->category?->name ?? '—' }}</dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Priority') }}</dt>
                <dd><x-priority-badge :priority="$ticket->priority" /></dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('SLA rule') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $slaRule?->name ?? __('None') }}</dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('SLA state') }}</dt>
                <dd><x-sla-badge :state="$ticket->slaState()" /></dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Response due') }}</dt>
                <dd class="font-medium {{ $ticket->responseSlaState() === \App\Enums\SlaStatus::Breached ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-slate-200' }}">
                    {{ $ticket->response_due_at?->format('M j, H:i') ?? '—' }}
                </dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Resolution due') }}</dt>
                <dd class="font-medium {{ $ticket->resolutionSlaState() === \App\Enums\SlaStatus::Breached ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-slate-200' }}">
                    {{ $ticket->due_at?->format('M j, H:i') ?? '—' }}
                </dd>
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('First response') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-200">
                    {{ $ticket->first_response_at?->diffForHumans() ?? __('Awaiting reply') }}
                </dd>
            </div>

            <div class="flex items-center justify-between gap-3">
                <dt class="text-slate-500 dark:text-slate-400">{{ __('Last activity') }}</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $ticket->updated_at->diffForHumans() }}</dd>
            </div>

            @if ($ticket->resolved_at)
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('Resolved') }}</dt>
                    <dd class="font-medium text-emerald-600 dark:text-emerald-400">{{ $ticket->resolved_at->format('M j, Y') }}</dd>
                </div>
            @endif
        </dl>

        @if ($ticket->tags->isNotEmpty())
            <div class="mt-4 flex flex-wrap gap-1.5 border-t border-slate-100 pt-3 dark:border-slate-800">
                @foreach ($ticket->tags as $tag)
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        #{{ $tag->name }}
                    </span>
                @endforeach
            </div>
        @endif
    </x-panel>
@endif
