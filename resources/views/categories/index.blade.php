<x-app-layout>
    <x-slot name="title">{{ __('Categories') }}</x-slot>

    @php $isAdmin = auth()->user()->hasPermission('categories.manage'); @endphp

    <x-page-header
        :title="__('Categories')"
        :description="__('How requests are classified inside each department, used for routing and reporting.')"
        :eyebrow="__('Workspace')"
    >
        @if ($isAdmin)
            <a
                href="{{ route('categories.create', ['department' => $selectedDepartment]) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500"
            >
                <x-nav-icon name="plus" class="h-4 w-4" />
                {{ __('New category') }}
            </a>
        @endif
    </x-page-header>

    <form method="GET" action="{{ route('categories.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/[0.03] dark:border-slate-800 dark:bg-slate-900">
        <label class="min-w-56">
            <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Department') }}</span>
            <select name="department" class="h-9 w-full rounded-lg border-slate-200 bg-slate-50/60 text-sm text-slate-700 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800">
                <option value="">{{ __('All departments') }}</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) $selectedDepartment === (string) $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">
            <x-nav-icon name="funnel" class="h-3.5 w-3.5" />
            {{ __('Filter') }}
        </button>

        @if ($selectedDepartment)
            <a href="{{ route('categories.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
                {{ __('Reset') }}
            </a>
        @endif
    </form>

    <x-panel :padded="false">
        @if ($categories->isEmpty())
            <div class="p-5">
                <x-empty-state :title="__('No categories yet')" :description="__('Create a category so requesters can classify their tickets.')" />
            </div>
        @else
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($categories as $category)
                    <li class="flex flex-wrap items-center gap-3 px-5 py-3.5">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300">
                            <x-nav-icon name="tag" class="h-4 w-4" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $category->name }}</p>

                                @unless ($category->is_active)
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                        {{ __('Inactive') }}
                                    </span>
                                @endunless
                            </div>

                            <p class="truncate text-[11px] text-slate-400 dark:text-slate-500">
                                {{ $category->department?->name ?? __('No department') }}
                                @if ($category->description)
                                    &middot; {{ $category->description }}
                                @endif
                            </p>
                        </div>

                        <a href="{{ route('tickets.index', ['q' => $category->name]) }}" class="shrink-0 rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold tabular-nums text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300">
                            {{ trans_choice(':count ticket|:count tickets', $category->tickets_count) }}
                        </a>

                        @if ($isAdmin)
                            <a href="{{ route('categories.edit', $category) }}" class="shrink-0 text-xs font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-300">
                                {{ __('Edit') }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-panel>
</x-app-layout>
