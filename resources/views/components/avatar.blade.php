@props(['user' => null, 'name' => null, 'size' => 'md', 'ring' => true])

@php
    $name ??= $user?->name ?? 'Unknown';
    $name = trim((string) $name) === '' ? 'Unknown' : $name;

    $initials = collect(explode(' ', $name))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $palettes = [
        'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-200',
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-200',
        'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-200',
        'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-200',
        'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-200',
        'bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-200',
    ];

    $palette = $palettes[abs(crc32($name)) % count($palettes)];

    $sizes = [
        'xs' => 'h-6 w-6 text-[10px]',
        'sm' => 'h-7 w-7 text-[11px]',
        'md' => 'h-9 w-9 text-xs',
        'lg' => 'h-11 w-11 text-sm',
    ];
@endphp

<span
    {{ $attributes->merge([
        'class' => 'grid shrink-0 place-items-center rounded-full font-semibold '.(($sizes[$size] ?? $sizes['md']).' '.($ring ? 'ring-2 ring-white dark:ring-slate-900 ' : '')).$palette,
    ]) }}
    title="{{ $name }}"
>
    {{ $initials ?: '?' }}
</span>
