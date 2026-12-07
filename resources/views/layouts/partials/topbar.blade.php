@php
    $user = auth()->user();
@endphp

<header class="sticky top-0 z-20 flex h-16 items-center gap-2 border-b border-slate-200/80 bg-white/80 px-4 backdrop-blur-md sm:gap-3 sm:px-6 lg:px-8 dark:border-slate-800/80 dark:bg-slate-900/80">
    <button
        type="button"
        @click="sidebarOpen = true"
        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 lg:hidden dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
        aria-label="{{ __('Open navigation') }}"
    >
        <x-nav-icon name="menu" />
    </button>

    <button
        type="button"
        @click="toggleSidebar()"
        :title="collapsed ? '{{ __('Expand sidebar') }}' : '{{ __('Collapse sidebar') }}'"
        class="hidden h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 lg:inline-flex dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
    >
        <x-nav-icon name="panel" />
    </button>

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $title ?? config('app.name') }}</p>
    </div>

    {{-- Quick search --}}
    <form action="{{ route('tickets.index') }}" method="GET" class="hidden md:block">
        <label class="relative block">
            <span class="pointer-events-none absolute inset-y-0 start-0 grid w-9 place-items-center text-slate-400">
                <x-nav-icon name="funnel" class="h-4 w-4" />
            </span>
            <input
                type="search"
                name="q"
                value="{{ request()->routeIs('tickets.index') ? request('q') : '' }}"
                placeholder="{{ __('Search tickets…') }}"
                class="h-9 w-56 rounded-lg border-slate-200 bg-slate-50/80 ps-9 pe-3 text-sm text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 lg:w-64 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:placeholder:text-slate-500 dark:focus:bg-slate-800"
            >
        </label>
    </form>

    {{-- Dark mode toggle --}}
    <div
        x-data="{
            dark: document.documentElement.classList.contains('dark'),
            toggle() {
                this.dark = ! this.dark;
                document.documentElement.classList.toggle('dark', this.dark);
                localStorage.setItem('theme', this.dark ? 'dark' : 'light');
            },
        }"
    >
        <button
            type="button"
            @click="toggle()"
            :aria-pressed="dark"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
            aria-label="{{ __('Toggle dark mode') }}"
        >
            <x-nav-icon name="sun" x-show="! dark" class="h-[18px] w-[18px]" />
            <x-nav-icon name="moon" x-cloak x-show="dark" class="h-[18px] w-[18px]" />
        </button>
    </div>

    {{-- Notifications --}}
    <div x-data="{ open: false }" class="relative">
        <button
            type="button"
            @click="open = ! open"
            @keydown.escape.window="open = false"
            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
            :aria-expanded="open"
            aria-label="{{ __('Notifications') }}"
        >
            <x-nav-icon name="bell" class="h-[18px] w-[18px]" />

            @if (($unreadNotifications ?? 0) > 0)
                <span class="absolute end-1.5 top-1.5 flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-60"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-rose-500 ring-2 ring-white dark:ring-slate-900"></span>
                </span>
            @endif
        </button>

        <div
            x-cloak
            x-show="open"
            x-transition.origin.top.right
            @click.outside="open = false"
            class="absolute end-0 z-50 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10 dark:border-slate-700 dark:bg-slate-800"
        >
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Notifications') }}</p>

                @if (($unreadNotifications ?? 0) > 0)
                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                        {{ trans_choice(':count unread|:count unread', $unreadNotifications) }}
                    </span>
                @endif
            </div>

            <div class="max-h-80 overflow-y-auto">
                @forelse ($recentNotifications ?? [] as $notification)
                    @php
                        $data = $notification->data ?? [];
                        $ticketId = $data['ticket_id'] ?? null;
                    @endphp

                    <a
                        href="{{ $ticketId ? route('tickets.show', $ticketId) : route('tickets.index') }}"
                        class="flex gap-3 border-b border-slate-100 px-4 py-3 transition last:border-0 hover:bg-slate-50 dark:border-slate-700/60 dark:hover:bg-slate-700/40"
                    >
                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full {{ $notification->read_at ? 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-400' : 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300' }}">
                            <x-nav-icon name="bell" class="h-4 w-4" />
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="block text-xs leading-relaxed text-slate-700 dark:text-slate-200">
                                {{ $data['message'] ?? __('You have a new notification.') }}
                            </span>
                            <span class="mt-1 block text-[11px] text-slate-400 dark:text-slate-500">
                                {{ $notification->created_at?->diffForHumans() }}
                            </span>
                        </span>

                        @unless ($notification->read_at)
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>
                        @endunless
                    </a>
                @empty
                    <p class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Nothing here yet — updates about your tickets will show up here.') }}
                    </p>
                @endforelse
            </div>

            @if (($unreadNotifications ?? 0) > 0)
                <form method="POST" action="{{ route('notifications.read') }}" class="border-t border-slate-200 p-2 dark:border-slate-700">
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded-lg px-3 py-2 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50 dark:text-indigo-300 dark:hover:bg-indigo-500/10"
                    >
                        {{ __('Mark all as read') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- User dropdown --}}
    <div x-data="{ open: false }" class="relative">
        <button
            type="button"
            @click="open = ! open"
            @keydown.escape.window="open = false"
            class="flex items-center gap-2 rounded-lg p-1.5 text-sm transition hover:bg-slate-100 dark:hover:bg-slate-800"
            :aria-expanded="open"
        >
            <x-avatar :user="$user" size="md" /> 
            <span class="hidden max-w-32 truncate font-medium text-slate-700 sm:block dark:text-slate-300">
                {{ $user?->name }}
            </span>
            <x-nav-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
        </button>

        <div
            x-cloak
            x-show="open"
            x-transition.origin.top.right
            @click.outside="open = false"
            class="absolute end-0 z-50 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800"
        >
            <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $user?->name }}</p>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $user?->email }}</p>
            </div>

            <div class="p-1">
                <a
                    href="{{ route('profile') }}"
                    class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700/60"
                >
                    <x-nav-icon name="user" class="h-4 w-4" />
                    {{ __('Profile') }}
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start text-sm text-slate-700 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700/60"
                    >
                        <x-nav-icon name="logout" class="h-4 w-4" />
                        {{ __('Log out') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
