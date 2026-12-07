<x-app-layout>
    <x-slot name="title">{{ __('Audit log') }}</x-slot>

    <x-page-header
        :title="__('Audit log')"
        :description="__('Every meaningful action taken in the workspace, newest first.')"
        :eyebrow="__('Administration')"
    >
        <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="shield" class="h-4 w-4 text-slate-400" />
            {{ trans_choice(':count entry|:count entries', $total) }}
        </span>
    </x-page-header>

    <form method="GET" action="{{ route('audit.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03] dark:border-slate-800 dark:bg-slate-900">
        <label class="min-w-64 flex-1">
            <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Search') }}</span>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('What happened…') }}" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
        </label>

        <label class="min-w-48">
            <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Event') }}</span>
            <select name="event" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
                <option value="">{{ __('Any event') }}</option>
                @foreach ($events as $event)
                    <option value="{{ $event }}" @selected(($filters['event'] ?? '') === $event)>{{ $event }}</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">
            <x-nav-icon name="funnel" class="h-3.5 w-3.5" />
            {{ __('Filter') }}
        </button>

        @if (! empty($filters))
            <a href="{{ route('audit.index') }}" class="pb-2 text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
                {{ __('Reset') }}
            </a>
        @endif
    </form>

    <x-panel :padded="false">
        @if ($logs->isEmpty())
            <div class="p-5">
                <x-empty-state icon="shield" :title="__('Nothing logged yet')" :description="__('Actions taken in the workspace will be recorded here.')" />
            </div>
        @else
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($logs as $log)
                    <li class="flex items-start gap-3 px-5 py-3">
                        <x-avatar :user="$log->user" size="sm" class="mt-0.5" />

                        <div class="min-w-0 flex-1">
                            <p class="text-xs leading-relaxed text-slate-700 dark:text-slate-200">{{ $log->description }}</p>

                            <p class="mt-0.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500">
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-500 dark:bg-slate-800 dark:text-slate-400">{{ $log->event }}</span>
                                <span>{{ $log->created_at->format('M j, Y · H:i') }}</span>
                                @if ($log->ip_address)
                                    <span>&middot; {{ $log->ip_address }}</span>
                                @endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-panel>

    @if ($logs->hasPages())
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
</x-app-layout>
