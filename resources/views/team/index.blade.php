<x-app-layout>
    <x-slot name="title">Team</x-slot>

    <x-page-header
        :title="__('Team')"
        :description="__('Agents and requesters with their roles, departments and current workload.')"
        :eyebrow="__('Administration')"
    >
        <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="users" class="h-4 w-4 text-slate-400" />
            {{ $totalAgents }} {{ __('agents') }} · {{ $totalRequesters }} {{ __('requesters') }}
        </span>
    </x-page-header>

    <div class="mb-4 flex flex-wrap gap-2">
        <a
            href="{{ route('team.index') }}"
            @class([
                'rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                'bg-slate-900 text-white dark:bg-white dark:text-slate-900' => $roleName === '',
                'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' => $roleName !== '',
            ])
        >
            {{ __('Everyone') }}
        </a>

        @foreach ($roles as $role)
            <a
                href="{{ route('team.index', ['role' => $role->name]) }}"
                @class([
                    'rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                    'bg-slate-900 text-white dark:bg-white dark:text-slate-900' => $roleName === $role->name,
                    'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' => $roleName !== $role->name,
                ])
            >
                {{ $role->label }}
            </a>
        @endforeach
    </div>

    <x-panel :padded="false">
        @if ($members->isEmpty())
            <div class="p-5">
                <x-empty-state icon="users" :title="__('No members found')" :description="__('Nobody matches this role filter.')" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                            <th class="px-5 py-2.5">{{ __('Member') }}</th>
                            <th class="px-5 py-2.5">{{ __('Role') }}</th>
                            <th class="px-5 py-2.5">{{ __('Department') }}</th>
                            <th class="px-5 py-2.5 text-end">{{ __('Open') }}</th>
                            <th class="px-5 py-2.5 text-end">{{ __('Closed') }}</th>
                            <th class="px-5 py-2.5 text-end">{{ __('Requested') }}</th>
                            <th class="px-5 py-2.5 text-end">{{ __('Status') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($members as $member)
                            <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$member" size="md" />

                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-slate-900 dark:text-white">
                                                {{ $member->name }}
                                                @if ($member->id === auth()->id())
                                                    <span class="ms-1 text-[11px] font-normal text-slate-400">({{ __('you') }})</span>
                                                @endif
                                            </p>
                                            <p class="truncate text-[11px] text-slate-400 dark:text-slate-500">{{ $member->email }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-3">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                        {{ $member->role?->label ?? __('Member') }}
                                    </span>

                                    @if ($member->job_title)
                                        <p class="mt-1 truncate text-[11px] text-slate-400 dark:text-slate-500">{{ $member->job_title }}</p>
                                    @endif
                                </td>

                                <td class="px-5 py-3 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $member->department?->name ?? '—' }}
                                </td>

                                <td class="px-5 py-3 text-end text-xs font-medium text-slate-700 tabular-nums dark:text-slate-200">{{ $member->active_count }}</td>
                                <td class="px-5 py-3 text-end text-xs text-slate-600 tabular-nums dark:text-slate-300">{{ $member->resolved_count }}</td>
                                <td class="px-5 py-3 text-end text-xs text-slate-600 tabular-nums dark:text-slate-300">{{ $member->requested_count }}</td>

                                <td class="px-5 py-3 text-end">
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide',
                                        'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300' => $member->is_active,
                                        'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' => ! $member->is_active,
                                    ])>
                                        <span class="h-1.5 w-1.5 rounded-full bg-current opacity-75"></span>
                                        {{ $member->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>

    @if ($members->hasPages())
        <div class="mt-4">
            {{ $members->links() }}
        </div>
    @endif
</x-app-layout>
