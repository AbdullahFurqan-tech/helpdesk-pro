<div>
    <label class="block">
        <span class="mb-1.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
            {{ __('Search') }}

            <span wire:loading wire:target="search" class="inline-flex items-center gap-1 text-[10px] font-medium normal-case tracking-normal text-indigo-500 dark:text-indigo-300">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-indigo-500"></span>
                {{ __('Searching…') }}
            </span>
        </span>

        <input
            type="search"
            wire:model.live.debounce.400ms="search"
            placeholder="{{ __('Reference, subject or text…') }}"
            autocomplete="off"
            class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800"
        >
    </label>
</div>
