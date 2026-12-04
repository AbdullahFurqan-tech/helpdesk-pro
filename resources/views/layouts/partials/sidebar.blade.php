@php
    $navItems = [
        ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
        ['route' => 'profile', 'label' => 'Profile', 'icon' => 'user'],
    ];
@endphp

{{-- Mobile backdrop --}}
<div
    x-cloak
    x-show="sidebarOpen"
    x-transition.opacity.duration.200ms
    @click="sidebarOpen = false"
    class="fixed inset-0 z-30 bg-slate-900/60 backdrop-blur-sm lg:hidden"
></div>

<aside
    class="fixed inset-y-0 start-0 z-40 flex w-64 flex-col border-e border-slate-200 bg-white transition-[width,transform] duration-200 ease-out dark:border-slate-800 dark:bg-slate-900"
    :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', collapsed ? 'lg:w-20' : 'lg:w-64']"
>
    {{-- Brand --}}
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 px-4 dark:border-slate-800">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white shadow-sm">
                HD
            </span>
            <span class="truncate text-sm font-semibold text-slate-900 dark:text-white" :class="collapsed ? 'lg:hidden' : ''">
                {{ config('app.name') }}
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
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @foreach ($navItems as $item)
            @php $active = request()->routeIs($item['route']); @endphp

            <a
                href="{{ route($item['route']) }}"
                title="{{ $item['label'] }}"
                @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => $active,
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100' => ! $active,
                ])
                :class="collapsed ? 'lg:justify-center lg:px-2' : ''"
            >
                <x-nav-icon :name="$item['icon']" />
                <span class="truncate" :class="collapsed ? 'lg:hidden' : ''">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Signed-in user --}}
    <div class="shrink-0 border-t border-slate-200 p-3 dark:border-slate-800">
        <div class="flex items-center gap-3 rounded-lg px-2 py-1.5" :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">
                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
            </span>
            <div class="min-w-0" :class="collapsed ? 'lg:hidden' : ''">
                <p class="truncate text-xs font-semibold text-slate-900 dark:text-white">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</p>
            </div>
        </div>
    </div>
</aside>
