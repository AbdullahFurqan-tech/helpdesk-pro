<div class="mt-3 grid gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2 lg:grid-cols-7 dark:border-slate-800">
    <label>
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
            {{ __('Status') }}
        </span>
        <select
            wire:model.live="status"
            class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:focus:bg-slate-800"
        >
            <option value="">{{ __('Any status') }}</option>
            @foreach ($statuses as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
            {{ __('Priority') }}
        </span>
        <select
            wire:model.live="priority"
            class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:focus:bg-slate-800"
        >
            <option value="">{{ __('Any priority') }}</option>
            @foreach ($priorities as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
            {{ __('Department') }}
        </span>
        <select
            wire:model.live="department"
            class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:focus:bg-slate-800"
        >
            <option value="">{{ __('Any department') }}</option>
            @foreach ($departments as $option)
                <option value="{{ $option->id }}">{{ $option->name }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
            {{ __('Assignee') }}
        </span>
        <select
            wire:model.live="assignee"
            class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:focus:bg-slate-800"
        >
            <option value="">{{ __('Anyone') }}</option>
            <option value="me">{{ __('Assigned to me') }}</option>
            <option value="unassigned">{{ __('Unassigned') }}</option>
        </select>
    </label>

    <label>
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
            {{ __('SLA') }}
        </span>
        <select
            wire:model.live="sla"
            class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:focus:bg-slate-800"
        >
            <option value="">{{ __('Any SLA state') }}</option>
            @foreach ($slaStates as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
            {{ __('Sort') }}
        </span>
        <select
            wire:model.live="sort"
            class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:focus:bg-slate-800"
        >
            <option value="newest">{{ __('Newest first') }}</option>
            <option value="updated">{{ __('Recently updated') }}</option>
            <option value="oldest">{{ __('Oldest first') }}</option>
            <option value="priority">{{ __('Highest priority') }}</option>
        </select>
    </label>

    <div class="flex items-end">
        <button
            type="button"
            wire:click="resetFilters"
            class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
        >
            <x-nav-icon name="close" class="h-3.5 w-3.5" />
            {{ __('Reset') }}
        </button>
    </div>
</div>
