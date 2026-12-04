@props(['label', 'value', 'hint' => null, 'icon' => 'ticket', 'tone' => 'indigo', 'href' => null])

@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300',
        'blue' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
        'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300',
        'slate' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
    ];

    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => 'group relative block rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/[0.03] transition hover:border-indigo-200 hover:shadow-md hover:shadow-indigo-900/[0.06] dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/40',
    ]) }}
>
    <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">
            {{ $label }}
        </p>

        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['indigo'] }}">
            <x-nav-icon :name="$icon" class="h-[18px] w-[18px]" />
        </span>
    </div>

    <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white">
        {{ $value }}
    </p>

    @if ($hint)
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</{{ $tag }}>
