<x-app-layout>
    <x-slot name="title">{{ __('SLA rules') }}</x-slot>

    <x-page-header
        :title="__('SLA rules')"
        :description="__('Response and resolution targets applied when a ticket is opened. The most specific rule wins: department plus priority, then department, then priority, then the desk default.')"
        :eyebrow="__('Settings')"
    />

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-panel :title="__('Active rules')" :padded="false">
                @if ($rules->isEmpty())
                    <div class="p-5">
                        <x-empty-state :title="__('No SLA rules yet')" :description="__('Tickets fall back to the priority targets until you add a rule.')" />
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($rules as $rule)
                            <li class="px-5 py-4">
                                <form method="POST" action="{{ route('settings.sla.update', $rule) }}" class="space-y-3">
                                    @csrf
                                    @method('PATCH')

                                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                        <div class="sm:col-span-2 lg:col-span-1">
                                            <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Name') }}</label>
                                            <input
                                                type="text"
                                                name="name"
                                                required
                                                maxlength="80"
                                                value="{{ old('name', $rule->name) }}"
                                                class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                                            >
                                        </div>

                                        <div>
                                            <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Priority') }}</label>
                                            <select name="priority" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                                                <option value="">{{ __('Any priority') }}</option>
                                                @foreach ($priorities as $priority)
                                                    <option value="{{ $priority->value }}" @selected($rule->priority === $priority->value)>{{ $priority->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Department') }}</label>
                                            <select name="department_id" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                                                <option value="">{{ __('Whole desk') }}</option>
                                                @foreach ($departments as $department)
                                                    <option value="{{ $department->id }}" @selected($rule->department_id === $department->id)>{{ $department->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Reply (h)') }}</label>
                                                <input
                                                    type="number"
                                                    name="first_response_hours"
                                                    min="1"
                                                    max="720"
                                                    required
                                                    value="{{ $rule->first_response_hours }}"
                                                    class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs tabular-nums text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                                                >
                                            </div>

                                            <div>
                                                <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Resolve (h)') }}</label>
                                                <input
                                                    type="number"
                                                    name="resolution_hours"
                                                    min="1"
                                                    max="2160"
                                                    required
                                                    value="{{ $rule->resolution_hours }}"
                                                    class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs tabular-nums text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                                                >
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                            <input type="checkbox" name="is_active" value="1" @checked($rule->is_active) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800">
                                            {{ __('Rule is active') }}
                                        </label>

                                        <div class="flex items-center gap-2">
                                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">
                                                {{ __('Save') }}
                                            </button>
                                        </div>
                                    </div>
                                </form>

                                <form method="POST" action="{{ route('settings.sla.destroy', $rule) }}" class="mt-2" onsubmit="return confirm('{{ __('Delete this SLA rule?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-semibold text-rose-600 transition hover:text-rose-500 dark:text-rose-400">
                                        {{ __('Delete rule') }}
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="space-y-4">
            <x-panel :title="__('How the clocks work')" :description="__('Every ticket runs two clocks from the moment it is opened.')">
                <dl class="space-y-3 text-xs">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Response clock') }}</dt>
                        <dd class="text-end font-medium text-slate-800 dark:text-slate-200">{{ __('Stops at the first public staff reply') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Resolution clock') }}</dt>
                        <dd class="text-end font-medium text-slate-800 dark:text-slate-200">{{ __('Stops when the ticket is resolved') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('At risk') }}</dt>
                        <dd class="text-end font-medium text-slate-800 dark:text-slate-200">
                            {{ __('Last :percent% of the window (minimum :minutes minutes)', [
                                'percent' => config('helpdesk.sla.at_risk_percent'),
                                'minutes' => config('helpdesk.sla.at_risk_min_minutes'),
                            ]) }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Breached') }}</dt>
                        <dd class="text-end font-medium text-slate-800 dark:text-slate-200">{{ __('The deadline has passed') }}</dd>
                    </div>
                </dl>

                <p class="mt-4 border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    {{ __('The scheduler checks every five minutes and escalates a breach once. Run it with php artisan schedule:work.') }}
                </p>
            </x-panel>

            <x-panel :title="__('Add a rule')">
                <form method="POST" action="{{ route('settings.sla.store') }}" class="space-y-3">
                    @csrf

                    <div>
                        <label for="new-name" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Name') }}</label>
                        <input id="new-name" type="text" name="name" required maxlength="80" value="{{ old('name') }}" placeholder="{{ __('VIP customers') }}" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                        @error('name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="new-priority" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Priority') }}</label>
                        <select id="new-priority" name="priority" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                            <option value="">{{ __('Any priority') }}</option>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="new-department" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Department') }}</label>
                        <select id="new-department" name="department_id" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                            <option value="">{{ __('Whole desk') }}</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}">{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="new-first" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Reply (h)') }}</label>
                            <input id="new-first" type="number" name="first_response_hours" min="1" max="720" required value="{{ old('first_response_hours', 8) }}" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs tabular-nums text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                        </div>

                        <div>
                            <label for="new-resolve" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Resolve (h)') }}</label>
                            <input id="new-resolve" type="number" name="resolution_hours" min="1" max="2160" required value="{{ old('resolution_hours', 72) }}" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs tabular-nums text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800">
                        {{ __('Rule is active') }}
                    </label>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-500">
                        <x-nav-icon name="plus" class="h-3.5 w-3.5" />
                        {{ __('Add rule') }}
                    </button>
                </form>
            </x-panel>
        </div>
    </div>
</x-app-layout>
