@php
    $user = auth()->user();
    $can = fn (string $permission): bool => $user?->hasPermission($permission) ?? false;
    $isStaff = $can('tickets.view-all') || $can('tickets.view-assigned');

    $workspace = [
        ['route' => 'dashboard', 'label' => __('Dashboard'), 'icon' => 'dashboard', 'active' => 'dashboard'],
        ['route' => 'tickets.index', 'label' => __('Tickets'), 'icon' => 'inbox', 'active' => 'tickets.*', 'badge' => $openTickets ?? null],
    ];

    if ($isStaff) {
        $workspace[] = ['route' => 'departments.index', 'label' => __('Departments'), 'icon' => 'building', 'active' => 'departments.*'];
        $workspace[] = ['route' => 'categories.index', 'label' => __('Categories'), 'icon' => 'tag', 'active' => 'categories.*'];
        $workspace[] = ['route' => 'team.index', 'label' => __('Team'), 'icon' => 'users', 'active' => 'team.*'];
    }

    $sections = [__('Workspace') => $workspace];

    $administration = [];

    if ($can('users.manage')) {
        $administration[] = ['route' => 'users.index', 'label' => __('Users'), 'icon' => 'user', 'active' => 'users.index'];
    }

    if ($can('reports.view')) {
        $administration[] = ['route' => 'reports.index', 'label' => __('Reports'), 'icon' => 'chart', 'active' => 'reports.*'];
        $administration[] = ['route' => 'analytics.index', 'label' => __('Analytics'), 'icon' => 'chart', 'active' => 'analytics.*'];
        $administration[] = ['route' => 'audit.index', 'label' => __('Audit log'), 'icon' => 'shield', 'active' => 'audit.*'];
    }

    if ($administration !== []) {
        $sections[__('Administration')] = $administration;
    }

    $settings = [];

    if ($can('settings.manage')) {
        $settings[] = ['route' => 'settings.priorities', 'label' => __('Priorities'), 'icon' => 'flag', 'active' => 'settings.priorities*'];
        $settings[] = ['route' => 'settings.statuses', 'label' => __('Statuses'), 'icon' => 'sparkles', 'active' => 'settings.statuses*'];
        $settings[] = ['route' => 'settings.sla', 'label' => __('SLA rules'), 'icon' => 'clock', 'active' => 'settings.sla*'];
        $settings[] = ['route' => 'settings.tags', 'label' => __('Tags'), 'icon' => 'tag', 'active' => 'settings.tags*'];
    }

    if ($can('roles.manage')) {
        $settings[] = ['route' => 'settings.roles', 'label' => __('Roles & permissions'), 'icon' => 'shield', 'active' => 'settings.roles*'];
    }

    if ($settings !== []) {
        $sections[__('Settings')] = $settings;
    }
@endphp

{{-- Mobile backdrop --}}
<div
    x-cloak
    x-show="sidebarOpen"
    x-transition.opacity.duration.200ms
    @click="sidebarOpen = false"
    class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-sm lg:hidden"
></div>

<aside
    class="fixed inset-y-0 start-0 z-40 flex w-64 flex-col border-e border-slate-200/80 bg-white transition-[width,transform] duration-200 ease-out dark:border-slate-800/80 dark:bg-slate-900"
    :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', collapsed ? 'lg:w-[76px]' : 'lg:w-64']"
>
    {{-- Brand --}}
    <div class="flex h-16 shrink-0 items-center gap-3 px-4">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 via-indigo-600 to-violet-600 text-[13px] font-bold text-white shadow-sm shadow-indigo-600/25">
                HD
            </span>
            <span class="min-w-0" :class="collapsed ? 'lg:hidden' : ''">
                <span class="block truncate text-sm font-semibold tracking-tight text-slate-900 dark:text-white">
                    {{ config('app.name') }}
                </span>
                <span class="block truncate text-[11px] text-slate-400 dark:text-slate-500">{{ __('Support workspace') }}</span>
            </span>
        </a>

        <button
            type="button"
            @click="sidebarOpen = false"
            class="ms-auto rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 lg:hidden dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
            aria-label="{{ __('Close navigation') }}"
        >
            <x-nav-icon name="close" />
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
        @foreach ($sections as $heading => $items)
            <div>
                <p
                    class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500"
                    :class="collapsed ? 'lg:hidden' : ''"
                >
                    {{ $heading }}
                </p>

                <div class="space-y-1">
                    @foreach ($items as $item)
                        @php $isActive = request()->routeIs($item['active']); @endphp

                        <a
                            href="{{ route($item['route']) }}"
                            title="{{ $item['label'] }}"
                            @class([
                                'group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => $isActive,
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/70 dark:hover:text-slate-100' => ! $isActive,
                            ])
                            :class="collapsed ? 'lg:justify-center lg:px-2' : ''"
                        >
                            <x-nav-icon :name="$item['icon']" class="h-[18px] w-[18px]" />

                            <span class="flex-1 truncate" :class="collapsed ? 'lg:hidden' : ''">{{ $item['label'] }}</span>

                            @if (! empty($item['badge']))
                                <span
                                    class="rounded-md px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $isActive ? 'bg-indigo-600/10 text-indigo-700 dark:bg-indigo-400/15 dark:text-indigo-200' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}"
                                    :class="collapsed ? 'lg:hidden' : ''"
                                >
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    {{-- Signed-in user --}}
    <div class="shrink-0 border-t border-slate-200/80 p-3 dark:border-slate-800/80">
        <div
            class="flex items-center gap-3 rounded-xl px-2 py-2"
            :class="collapsed ? 'lg:justify-center lg:px-0' : ''"
        >
            <x-avatar :user="$user" size="md" />

            <div class="min-w-0 flex-1" :class="collapsed ? 'lg:hidden' : ''">
                <p class="truncate text-xs font-semibold text-slate-900 dark:text-white">{{ $user?->name }}</p>
                <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $user?->roleLabel() }}
                </p>
            </div>

            <a
                href="{{ route('profile') }}"
                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                :class="collapsed ? 'lg:hidden' : ''"
                title="{{ __('Account settings') }}"
            >
                <x-nav-icon name="user" class="h-4 w-4" />
            </a>
        </div>
    </div>
</aside>
