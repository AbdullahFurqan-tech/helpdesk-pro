@props(['icon' => 'inbox', 'title', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 px-6 py-12 text-center dark:border-slate-700']) }}>
    <span class="grid h-11 w-11 place-items-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
        <x-nav-icon :name="$icon" />
    </span>

    <p class="mt-3 text-sm font-medium text-slate-900 dark:text-white">{{ $title }}</p>

    @if ($description)
        <p class="mt-1 max-w-sm text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $description }}</p>
    @endif
</div>
