<x-app-layout>
    <x-slot name="title">{{ __('Ticket statuses') }}</x-slot>

    <x-page-header
        :title="__('Ticket statuses')"
        :description="__('Control which statuses agents can move a ticket through and what each one means.')"
        :eyebrow="__('Settings')"
    />

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($statuses as $status)
            <x-panel>
                <x-slot name="actions">
                    <x-status-badge :status="\App\Enums\TicketStatus::from($status->key)" />
                </x-slot>

                <x-slot name="title">{{ $status->label() }}</x-slot>
                <x-slot name="description">
                    {{ trans_choice(':count ticket is here|:count tickets are here', $counts[$status->key] ?? 0) }}
                </x-slot>

                <form method="POST" action="{{ route('settings.statuses.update', $status) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="status-description-{{ $status->id }}" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                            {{ __('What it means') }}
                        </label>
                        <textarea
                            id="status-description-{{ $status->id }}"
                            name="description"
                            rows="2"
                            maxlength="300"
                            class="w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                        >{{ old('description', $status->description) }}</textarea>
                    </div>

                    <div class="flex items-end gap-3">
                        <div class="w-24">
                            <label for="status-order-{{ $status->id }}" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
                                {{ __('Order') }}
                            </label>
                            <input
                                id="status-order-{{ $status->id }}"
                                type="number"
                                name="sort_order"
                                min="0"
                                max="99"
                                required
                                value="{{ old('sort_order', $status->sort_order) }}"
                                class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs tabular-nums text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                            >
                        </div>

                        <label class="inline-flex flex-1 items-center gap-2 pb-2 text-xs text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $status->is_active)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800">
                            {{ __('Agents can select this status') }}
                        </label>

                        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">
                            {{ __('Save') }}
                        </button>
                    </div>
                </form>
            </x-panel>
        @endforeach
    </div>

    <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">
        {{ __('Resolved and Closed are treated as final: requesters can reopen those tickets, and closing records the time it happened.') }}
    </p>
</x-app-layout>
