@php
    $presets = [7 => __('7 days'), 30 => __('30 days'), 90 => __('90 days')];
    $routeName = request()->route()?->getName();
@endphp

<div class="mb-6 flex flex-col gap-3 rounded-xl border border-slate-200/80 bg-white p-3 shadow-sm shadow-slate-900/[0.03] sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($presets as $days => $label)
            @php $active = $range->preset() === $days.'d'; @endphp

            <a
                href="{{ route($routeName, \App\Support\ReportRange::trailing($days)->query()) }}"
                @class([
                    'rounded-lg px-2.5 py-1.5 text-xs font-semibold transition',
                    'bg-slate-900 text-white dark:bg-white dark:text-slate-900' => $active,
                    'border border-slate-200 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800' => ! $active,
                ])
            >
                {{ $label }}
            </a>
        @endforeach

        <span class="ms-1 hidden text-[11px] text-slate-400 sm:inline dark:text-slate-500">{{ $range->label() }}</span>
    </div>

    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-2">
        <input
            type="date"
            name="from"
            value="{{ $range->from->toDateString() }}"
            aria-label="{{ __('From date') }}"
            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
        >
        <span class="text-xs text-slate-400">–</span>
        <input
            type="date"
            name="to"
            value="{{ $range->to->toDateString() }}"
            aria-label="{{ __('To date') }}"
            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
        >

        <button
            type="submit"
            class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-500"
        >
            {{ __('Apply') }}
        </button>
    </form>
</div>
