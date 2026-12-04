<header class="sticky top-0 z-20 flex h-16 items-center gap-2 border-b border-slate-200 bg-white/85 px-4 backdrop-blur sm:gap-3 sm:px-6 lg:px-8 dark:border-slate-800 dark:bg-slate-900/85">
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
            <x-nav-icon name="sun" x-show="! dark" />
            <x-nav-icon name="moon" x-cloak x-show="dark" />
        </button>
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
            <span class="grid h-8 w-8 place-items-center rounded-full bg-indigo-600 text-xs font-semibold text-white">
                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
            </span>
            <span class="hidden max-w-32 truncate font-medium text-slate-700 sm:block dark:text-slate-300">
                {{ auth()->user()->name }}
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
                <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</p>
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
