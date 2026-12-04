<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · '.config('app.name') : config('app.name') }}</title>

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
        <div class="flex min-h-screen flex-col items-center justify-center bg-slate-100 px-4 py-10 dark:bg-slate-950">
            <a href="/" class="mb-8 flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white shadow-sm">
                    HD
                </span>
                <span class="text-base font-semibold text-slate-900 dark:text-white">{{ config('app.name') }}</span>
            </a>

            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {{ $slot }}
            </div>

            <p class="mt-6 text-xs text-slate-500 dark:text-slate-500">
                {{ config('app.name') }} &middot; {{ now()->year }}
            </p>
        </div>

        @livewireScripts
    </body>
</html>
