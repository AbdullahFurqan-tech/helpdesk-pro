@php
    $links = [
        ['route' => 'reports.volume', 'label' => __('Ticket volume')],
        ['route' => 'reports.resolution', 'label' => __('Resolution time')],
        ['route' => 'reports.agents', 'label' => __('Agent performance')],
        ['route' => 'reports.departments', 'label' => __('Department performance')],
        ['route' => 'reports.sla', 'label' => __('SLA compliance')],
        ['route' => 'reports.customers', 'label' => __('Customer activity')],
    ];
@endphp

<nav class="mb-4 flex flex-wrap gap-1.5 rounded-xl border border-slate-200/80 bg-white p-1.5 shadow-sm shadow-slate-900/[0.03] dark:border-slate-800 dark:bg-slate-900">
    <a
        href="{{ route('reports.index', $range->query()) }}"
        @class([
            'rounded-lg px-3 py-1.5 text-xs font-semibold transition',
            'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => request()->routeIs('reports.index'),
            'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/70 dark:hover:text-slate-100' => ! request()->routeIs('reports.index'),
        ])
    >
        {{ __('Overview') }}
    </a>

    @foreach ($links as $link)
        @php $active = request()->routeIs($link['route']); @endphp

        <a
            href="{{ route($link['route'], $range->query()) }}"
            @class([
                'rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => $active,
                'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/70 dark:hover:text-slate-100' => ! $active,
            ])
        >
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
