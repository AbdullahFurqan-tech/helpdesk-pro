<x-panel :title="__('Status & priority')" :description="__('Move the ticket along and re-prioritise it without reloading the page.')">
    <form wire:submit="save" class="space-y-3">
        <label class="block">
            <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                {{ __('Status') }}
            </span>
            <select
                wire:model="status"
                class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
            >
                @foreach ($statuses as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
            @error('status')
                <span class="mt-1 block text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</span>
            @enderror
        </label>

        <label class="block">
            <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                {{ __('Priority') }}
            </span>
            <select
                wire:model="priority"
                class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
            >
                @foreach ($priorities as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
            @error('priority')
                <span class="mt-1 block text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</span>
            @enderror
        </label>

        <label class="block">
            <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                {{ __('Timeline note') }}
            </span>
            <input
                type="text"
                wire:model="note"
                maxlength="500"
                placeholder="{{ __('Optional note for the timeline') }}"
                class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
            >
            @error('note')
                <span class="mt-1 block text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</span>
            @enderror
        </label>

        <button
            type="submit"
            class="w-full rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
            wire:loading.attr="disabled"
            wire:target="save"
        >
            <span wire:loading.remove wire:target="save">{{ __('Save changes') }}</span>
            <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
        </button>

        @if ($feedback)
            <p class="rounded-lg bg-emerald-50 px-3 py-2 text-[11px] font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                {{ $feedback }}
            </p>
        @endif
    </form>
</x-panel>
