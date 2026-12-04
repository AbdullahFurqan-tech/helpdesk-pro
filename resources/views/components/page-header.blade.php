@props(['title', 'description' => null, 'eyebrow' => null])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400">
                {{ $eyebrow }}
            </p>
        @endif

        <h1 class="mt-1 truncate text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">
            {{ $title }}
        </h1>

        @if ($description)
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                {{ $description }}
            </p>
        @endif
    </div>

    @if (! $slot->isEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
