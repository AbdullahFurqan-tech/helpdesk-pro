<x-app-layout>
    <x-slot name="title">{{ __('Priorities') }}</x-slot>

    <x-page-header
        :title="__('Priorities')"
        :description="__('Set the response and resolution targets for each priority level. Tickets inherit the target of the priority they are opened with.')"
        :eyebrow="__('Settings')"
    />

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($priorities as $priority)
            <x-panel>
                <x-slot name="actions">
                    <x-priority-badge :priority="\App\Enums\TicketPriority::from($priority->key)" />
                </x-slot>

                <x-slot name="title">{{ $priority->label() }}</x-slot>
                <x-slot name="description">
                    {{ trans_choice(':count ticket uses this level|:count tickets use this level', $counts[$priority->key] ?? 0) }}
                </x-slot>

                <form method="POST" action="{{ route('settings.priorities.update', $priority) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="description-{{ $priority->id }}" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                            {{ __('Guideline shown to agents') }}
                        </label>
                        <textarea
                            id="description-{{ $priority->id }}"
                            name="description"
                            rows="2"
                            maxlength="300"
                            class="w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                        >{{ old('description', $priority->description) }}</textarea>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="first-{{ $priority->id }}" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                                {{ __('First reply (h)') }}
                            </label>
                            <input
                                id="first-{{ $priority->id }}"
                                type="number"
                                name="first_response_hours"
                                min="1"
                                max="720"
                                required
                                value="{{ old('first_response_hours', $priority->first_response_hours) }}"
                                class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs tabular-nums text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                            >
                        </div>

                        <div>
                            <label for="resolve-{{ $priority->id }}" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                                {{ __('Resolve (h)') }}
                            </label>
                            <input
                                id="resolve-{{ $priority->id }}"
                                type="number"
                                name="resolution_hours"
                                min="1"
                                max="2160"
                                required
                                value="{{ old('resolution_hours', $priority->resolution_hours) }}"
                                class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs tabular-nums text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                            >
                        </div>

                        <div>
                            <label for="order-{{ $priority->id }}" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                                {{ __('Order') }}
                            </label>
                            <input
                                id="order-{{ $priority->id }}"
                                type="number"
                                name="sort_order"
                                min="0"
                                max="99"
                                required
                                value="{{ old('sort_order', $priority->sort_order) }}"
                                class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs tabular-nums text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                            >
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $priority->is_active)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800">
                            {{ __('Selectable on new tickets') }}
                        </label>

                        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">
                            {{ __('Save') }}
                        </button>
                    </div>

                    @if ($priority->slaRules->isNotEmpty())
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ __('SLA rules override these defaults:') }}
                            {{ $priority->slaRules->map(fn ($rule) => $rule->name.' ('.($rule->department?->name ?? __('desk')).')')->implode(', ') }}
                        </p>
                    @endif
                </form>
            </x-panel>
        @endforeach
    </div>
</x-app-layout>
