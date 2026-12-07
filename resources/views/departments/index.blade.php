<x-app-layout>
    <x-slot name="title">{{ __('Departments') }}</x-slot>

    @php $isAdmin = auth()->user()->hasPermission('departments.manage'); @endphp

    <x-page-header
        :title="__('Departments')"
        :description="__('The teams that own queues, categories and the people who work them.')"
        :eyebrow="__('Workspace')"
    >
        @if ($isAdmin)
            <a
                href="{{ route('departments.create') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500"
            >
                <x-nav-icon name="plus" class="h-4 w-4" />
                {{ __('New department') }}
            </a>
        @endif
    </x-page-header>

    <x-panel :padded="false">
        @if ($departments->isEmpty())
            <div class="p-5">
                <x-empty-state :title="__('No departments yet')" :description="__('Create the first department to start routing tickets.')" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                            <th class="px-5 py-2.5">{{ __('Department') }}</th>
                            <th class="px-5 py-2.5 text-center">{{ __('People') }}</th>
                            <th class="px-5 py-2.5 text-center">{{ __('Categories') }}</th>
                            <th class="px-5 py-2.5 text-center">{{ __('Tickets') }}</th>
                            <th class="px-5 py-2.5">{{ __('State') }}</th>
                            @if ($isAdmin)
                                <th class="px-5 py-2.5 text-end"></th>
                            @endif
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($departments as $department)
                            <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                            <x-nav-icon name="building" class="h-4 w-4" />
                                        </span>

                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $department->name }}</p>
                                            <p class="truncate text-[11px] text-slate-400 dark:text-slate-500">
                                                {{ $department->email ?? $department->description ?? __('No description') }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $department->users_count }}</td>
                                <td class="px-5 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $department->categories_count }}</td>
                                <td class="px-5 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">
                                    <a href="{{ route('tickets.index', ['department' => $department->id]) }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-300">
                                        {{ $department->tickets_count }}
                                    </a>
                                </td>

                                <td class="px-5 py-3">
                                    @if ($department->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            {{ __('Active') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                            {{ __('Inactive') }}
                                        </span>
                                    @endif
                                </td>

                                @if ($isAdmin)
                                    <td class="whitespace-nowrap px-5 py-3 text-end">
                                        <a href="{{ route('departments.edit', $department) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-300">
                                            {{ __('Edit') }}
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>

    @if ($unassignedTickets > 0)
        <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
            {{ trans_choice(':count ticket is not attached to a department.|:count tickets are not attached to a department.', $unassignedTickets) }}
        </p>
    @endif
</x-app-layout>
