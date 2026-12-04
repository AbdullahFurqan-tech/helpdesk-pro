<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">
                {{ __('Welcome back, :name', ['name' => auth()->user()->name]) }}
            </h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ __('Here is a snapshot of your helpdesk today.') }}
            </p>
        </div>
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
            {{ now()->format('l, F j, Y') }}
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => __('Open tickets'), 'value' => '0', 'hint' => __('Awaiting first response')],
            ['label' => __('In progress'), 'value' => '0', 'hint' => __('Assigned to an agent')],
            ['label' => __('Resolved today'), 'value' => '0', 'hint' => __('Closed in the last 24 hours')],
            ['label' => __('Avg. first response'), 'value' => '—', 'hint' => __('Not enough data yet')],
        ] as $stat)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $stat['label'] }}</p>
                <p class="mt-3 text-3xl font-semibold text-slate-900 dark:text-white">{{ $stat['value'] }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $stat['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Recent tickets') }}</h3>

            <div class="mt-8 flex flex-col items-center justify-center rounded-lg border border-dashed border-slate-300 px-6 py-10 text-center dark:border-slate-700">
                <span class="grid h-11 w-11 place-items-center rounded-full bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                    <x-nav-icon name="ticket" />
                </span>
                <p class="mt-3 text-sm font-medium text-slate-900 dark:text-white">{{ __('No tickets yet') }}</p>
                <p class="mt-1 max-w-sm text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Tickets will appear here once the ticketing module is wired up in a later phase.') }}
                </p>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Foundation status') }}</h3>

            <ul class="mt-4 space-y-3 text-sm">
                @foreach ([
                    __('Breeze + Livewire authentication'),
                    __('Alpine-powered responsive shell'),
                    __('Light and dark themes'),
                    __('Profile management'),
                ] as $item)
                    <li class="flex items-start gap-2 text-slate-600 dark:text-slate-300">
                        <x-nav-icon name="check" class="mt-0.5 h-4 w-4 text-emerald-500" />
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-app-layout>
