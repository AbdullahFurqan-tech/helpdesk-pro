<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · '.config('app.name') : config('app.name') }}</title>

        {{-- Apply the saved theme before paint to avoid a flash. --}}
        <script>
            (function () {
                var stored = localStorage.getItem('theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', stored ? stored === 'dark' : prefersDark);
            })();
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans antialiased text-slate-800 selection:bg-indigo-500/20 dark:text-slate-200">
        <div
            x-data="{
                sidebarOpen: false,
                collapsed: localStorage.getItem('sidebar-collapsed') === '1',
                toggleSidebar() {
                    this.collapsed = ! this.collapsed;
                    localStorage.setItem('sidebar-collapsed', this.collapsed ? '1' : '0');
                },
            }"
            class="min-h-screen bg-slate-50 dark:bg-slate-950"
        >
            @include('layouts.partials.sidebar')

            <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-out" :class="collapsed ? 'lg:pl-[76px]' : 'lg:pl-64'">
                @include('layouts.partials.topbar')

                <main class="flex-1 px-4 py-7 sm:px-6 lg:px-8">
                    <div class="mx-auto w-full max-w-7xl">
                        @if (session('success') || session('error'))
                            <div
                                x-data="{ show: true }"
                                x-show="show"
                                x-init="setTimeout(() => show = false, 6000)"
                                x-transition.opacity
                                @class([
                                    'mb-4 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-sm',
                                    'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200' => session('success'),
                                    'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200' => ! session('success'),
                                ])
                            >
                                <x-nav-icon :name="session('success') ? 'check' : 'alert'" class="mt-0.5 h-4 w-4" />
                                <p class="flex-1">{{ session('success') ?? session('error') }}</p>

                                <button type="button" @click="show = false" class="opacity-60 transition hover:opacity-100" aria-label="{{ __('Dismiss') }}">
                                    <x-nav-icon name="close" class="h-4 w-4" />
                                </button>
                            </div>
                        @endif

                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
