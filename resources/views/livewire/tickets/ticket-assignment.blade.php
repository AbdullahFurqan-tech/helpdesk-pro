<div>
@if ($canAssign)
    <x-panel :title="__('Assignment & routing')" :description="__('Hand the ticket to an agent and route it to the right department.')">
        <form wire:submit="save" class="space-y-3">
            <label class="block">
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    {{ $ticket->agent ? __('Reassign to') : __('Assign to') }}
                </span>
                <select
                    wire:model="assigned_to"
                    class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                >
                    <option value="">{{ __('Unassigned') }}</option>
                    @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                    @endforeach
                </select>
                @error('assigned_to')
                    <span class="mt-1 block text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    {{ __('Department') }}
                </span>
                <select
                    wire:model="department_id"
                    class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                >
                    <option value="">{{ __('No department') }}</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
                @error('department_id')
                    <span class="mt-1 block text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                    {{ __('Routing note') }}
                </span>
                <input
                    type="text"
                    wire:model="note"
                    maxlength="255"
                    placeholder="{{ __('Optional routing note') }}"
                    class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                >
                @error('note')
                    <span class="mt-1 block text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</span>
                @enderror
            </label>

            <button
                type="submit"
                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-60 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span wire:loading.remove wire:target="save">{{ __('Save assignment') }}</span>
                <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
            </button>

            @if ($feedback)
                <p class="rounded-lg bg-emerald-50 px-3 py-2 text-[11px] font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                    {{ $feedback }}
                </p>
            @endif
        </form>
    </x-panel>
@endif
</div>
