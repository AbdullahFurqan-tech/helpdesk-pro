<x-app-layout>
    <x-slot name="title">{{ __('Customer activity') }}</x-slot>

    @php
        $totalOpened = $customers->sum('opened');
        $totalReplies = $customers->sum('replies');
    @endphp

    <x-page-header
        :title="__('Customer activity')"
        :description="__('Who is opening tickets, what is still open and how much conversation they add.')"
        :eyebrow="__('Reports')"
    >
        <a href="{{ route('reports.index', $range->query()) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
            <x-nav-icon name="arrow-left" class="h-4 w-4" />
            {{ __('All reports') }}
        </a>
    </x-page-header>

    @include('reports._nav')
    @include('reports._range')

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="__('Customers')" :value="$customers->count()" :hint="__('Opened a ticket in the period')" icon="users" tone="indigo" />
        <x-stat-card :label="__('Tickets opened')" :value="$totalOpened" :hint="__('By those customers')" icon="inbox" tone="blue" />
        <x-stat-card :label="__('Customer replies')" :value="$totalReplies" :hint="__('Messages sent in the period')" icon="mail" tone="emerald" />
    </div>

    <div class="mt-4">
        <x-panel :title="__('Per customer')" :description="__('Busiest first, top 50')" :padded="false">
            @if ($customers->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="__('No customer activity')" :description="__('Tickets opened in this period will appear here.')" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200/80 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-[0.1em] text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                                <th class="px-5 py-2.5">{{ __('Customer') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Opened') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Open now') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Resolved') }}</th>
                                <th class="px-4 py-2.5 text-center">{{ __('Replies') }}</th>
                                <th class="px-5 py-2.5 text-end">{{ __('Last ticket') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($customers->take(50) as $row)
                                <tr class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3">
                                        <span class="flex items-center gap-2">
                                            <x-avatar :user="$row['user']" size="sm" />
                                            <span class="min-w-0">
                                                <a href="{{ route('users.show', $row['user']) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300">
                                                    {{ $row['name'] }}
                                                </a>
                                                <span class="block truncate text-[11px] text-slate-400 dark:text-slate-500">{{ $row['user']->email }}</span>
                                            </span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['opened'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['open'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-emerald-600 dark:text-emerald-400">{{ $row['resolved'] }}</td>
                                    <td class="px-4 py-3 text-center text-xs tabular-nums text-slate-600 dark:text-slate-300">{{ $row['replies'] }}</td>
                                    <td class="px-5 py-3 text-end text-xs text-slate-500 dark:text-slate-400">
                                        {{ $row['last_at']?->format('M j, Y') ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-panel>
    </div>

    <p class="mt-4 text-[11px] text-slate-400 dark:text-slate-500">
        {{ __('Opened counts tickets created in the period. Open now is the live queue and resolved counts settled tickets, whenever they were opened. Replies are public customer messages sent in the period.') }}
    </p>
</x-app-layout>
