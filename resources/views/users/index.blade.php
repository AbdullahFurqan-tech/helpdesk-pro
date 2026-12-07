<x-app-layout>
    <x-slot name="title">{{ __('Users') }}</x-slot>

    <x-page-header
        :title="__('Users')"
        :description="__('Everyone with an account: customers who open tickets and the agents who work them.')"
        :eyebrow="__('Administration')"
    >
        <a
            href="{{ route('users.create') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500"
        >
            <x-nav-icon name="plus" class="h-4 w-4" />
            {{ __('Add user') }}
        </a>
    </x-page-header>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['label' => __('All users'), 'value' => $counts['all']],
            ['label' => __('Admins'), 'value' => $counts['admins']],
            ['label' => __('Agents'), 'value' => $counts['agents']],
            ['label' => __('Customers'), 'value' => $counts['requesters']],
        ] as $card)
            <div class="rounded-xl border border-slate-200/80 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ $card['label'] }}</p>
                <p class="mt-1 text-xl font-semibold tabular-nums text-slate-900 dark:text-white">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('users.index') }}" class="mb-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03] dark:border-slate-800 dark:bg-slate-900">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <label class="lg:col-span-2">
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Search') }}</span>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Name, email or job title…') }}" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
            </label>

            <label>
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Role') }}</span>
                <select name="role" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
                    <option value="">{{ __('Any role') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected(($filters['role'] ?? '') === $role->name)>{{ $role->label }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Department') }}</span>
                <select name="department" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
                    <option value="">{{ __('Any department') }}</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) ($filters['department'] ?? '') === (string) $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('State') }}</span>
                <select name="state" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
                    <option value="">{{ __('Everyone') }}</option>
                    <option value="active" @selected(($filters['state'] ?? '') === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected(($filters['state'] ?? '') === 'inactive')>{{ __('Deactivated') }}</option>
                </select>
            </label>
        </div>

        <div class="mt-3 flex items-center justify-end gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
            @if (! empty($filters))
                <a href="{{ route('users.index') }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
                    {{ __('Reset') }}
                </a>
            @endif

            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">
                <x-nav-icon name="funnel" class="h-3.5 w-3.5" />
                {{ __('Apply filters') }}
            </button>
        </div>
    </form>

    <x-panel :padded="false">
        @if ($users->isEmpty())
            <div class="p-5">
                <x-empty-state :title="__('No users match these filters')" :description="__('Try a different search or clear the filters.')" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                            <th class="px-5 py-2.5">{{ __('User') }}</th>
                            <th class="px-5 py-2.5">{{ __('Role') }}</th>
                            <th class="px-5 py-2.5">{{ __('Department') }}</th>
                            <th class="px-5 py-2.5 text-center">{{ __('Tickets') }}</th>
                            <th class="px-5 py-2.5">{{ __('State') }}</th>
                            <th class="px-5 py-2.5 text-end"></th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($users as $member)
                            <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3">
                                    <span class="flex items-center gap-3">
                                        <x-avatar :user="$member" size="sm" />
                                        <span class="min-w-0">
                                            <a href="{{ route('users.show', $member) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">
                                                {{ $member->name }}
                                            </a>
                                            <span class="block truncate text-[11px] text-slate-400 dark:text-slate-500">{{ $member->email }}</span>
                                        </span>
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $member->role?->label ?? __('Member') }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $member->department?->name ?? '—' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">
                                    {{ $member->tickets_count }}
                                    @if ($member->assigned_tickets_count > 0)
                                        <span class="text-slate-400 dark:text-slate-500">({{ $member->assigned_tickets_count }} {{ __('assigned') }})</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-3">
                                    @if ($member->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            {{ __('Active') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            {{ __('Deactivated') }}
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-3 text-end">
                                    <a href="{{ route('users.edit', $member) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-300">
                                        {{ __('Edit') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>

    @if ($users->hasPages())
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
</x-app-layout>
