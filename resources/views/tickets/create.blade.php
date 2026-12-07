<x-app-layout>
    <x-slot name="title">{{ __('New ticket') }}</x-slot>

    <div class="mb-4">
        <a
            href="{{ route('tickets.index') }}"
            class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
        >
            <x-nav-icon name="arrow-left" class="h-3.5 w-3.5" />
            {{ __('Back to tickets') }}
        </a>
    </div>

    <livewire:tickets.ticket-create />
</x-app-layout>
