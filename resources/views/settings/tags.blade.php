<x-app-layout>
    <x-slot name="title">{{ __('Tags') }}</x-slot>

    <x-page-header
        :title="__('Tags')"
        :description="__('Lightweight labels agents can add to tickets for extra context: escalation, vip, hardware and so on.')"
        :eyebrow="__('Settings')"
    />

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-panel :title="__('All tags')" :padded="false">
                @if ($tags->isEmpty())
                    <div class="p-5">
                        <x-empty-state icon="tag" :title="__('No tags yet')" :description="__('Create a tag, then add it from any ticket.')" />
                    </div>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($tags as $tag)
                            <li class="flex items-center gap-3 px-5 py-3">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    #{{ $tag->name }}
                                </span>

                                <span class="text-[11px] text-slate-400 dark:text-slate-500">
                                    {{ trans_choice(':count ticket|:count tickets', $tag->tickets_count) }}
                                </span>

                                <form method="POST" action="{{ route('settings.tags.destroy', $tag) }}" class="ms-auto" onsubmit="return confirm('{{ __('Delete this tag?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-semibold text-rose-600 transition hover:text-rose-500 dark:text-rose-400">
                                        {{ __('Delete') }}
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <x-panel :title="__('Create a tag')">
            <form method="POST" action="{{ route('settings.tags.store') }}" class="space-y-3">
                @csrf

                <div>
                    <label for="tag-name" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Name') }}</label>
                    <input id="tag-name" type="text" name="name" required maxlength="40" value="{{ old('name') }}" placeholder="{{ __('escalation') }}" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                    @error('name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="tag-color" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ __('Colour') }}</label>
                    <select id="tag-color" name="color" class="h-9 w-full rounded-lg border-slate-200 bg-white text-xs text-slate-700 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                        @foreach (['slate', 'blue', 'indigo', 'emerald', 'amber', 'red', 'violet', 'sky'] as $color)
                            <option value="{{ $color }}" @selected(old('color') === $color)>{{ ucfirst($color) }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-500">
                    <x-nav-icon name="plus" class="h-3.5 w-3.5" />
                    {{ __('Create tag') }}
                </button>
            </form>
        </x-panel>
    </div>
</x-app-layout>
