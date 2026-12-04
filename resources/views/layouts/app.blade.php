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
    <body class="font-sans antialiased text-slate-800 dark:text-slate-200">
        <div
            x-data="{
                sidebarOpen: false,
                collapsed: localStorage.getItem('sidebar-collapsed') === '1',
                toggleSidebar() {
                    this.collapsed = ! this.collapsed;
                    localStorage.setItem('sidebar-collapsed', this.collapsed ? '1' : '0');
                },
            }"
            class="min-h-screen bg-slate-100 dark:bg-slate-950"
        >
            @include('layouts.partials.sidebar')

            <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-out" :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'">
                @include('layouts.partials.topbar')

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <div class="mx-auto w-full max-w-7xl">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
