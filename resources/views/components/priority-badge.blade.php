@props(['priority'])

@php
    $priority = $priority instanceof \App\Enums\TicketPriority
        ? $priority
        : \App\Enums\TicketPriority::from($priority);

    $tones = [
        'slate' => 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-500/10 dark:text-slate-300 dark:ring-slate-400/25',
        'blue' => 'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/25',
        'orange' => 'bg-orange-50 text-orange-700 ring-orange-600/20 dark:bg-orange-500/10 dark:text-orange-300 dark:ring-orange-400/25',
        'red' => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/25',
    ];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.$tones[$priority->tone()],
]) }}>
    <span class="h-1.5 w-1.5 rounded-sm bg-current opacity-80"></span>
    {{ $priority->label() }}
</span>
