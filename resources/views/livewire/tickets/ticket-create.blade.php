<div>
    <x-page-header
        :title="__('Open a ticket')"
        :description="__('Tell us what is going on. The more detail you share, the faster we can help.')"
        :eyebrow="__('New request')"
    />

    <form wire:submit="save" class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <x-panel :title="__('Request details')">
                <div class="space-y-4">
                    <div>
                        <label for="ticket-subject" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            {{ __('Subject') }}
                        </label>
                        <input
                            id="ticket-subject"
                            type="text"
                            wire:model="subject"
                            required
                            maxlength="150"
                            placeholder="{{ __('A short summary of the problem') }}"
                            class="h-10 w-full rounded-lg border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                        >
                        @error('subject')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="ticket-category" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ __('Category') }}
                            </label>
                            <select
                                id="ticket-category"
                                wire:model="category_id"
                                required
                                class="h-10 w-full rounded-lg border-slate-200 bg-white text-sm text-slate-800 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                            >
                                <option value="">{{ __('Choose a category') }}</option>

                                @foreach ($categories->groupBy(fn ($category) => $category->department?->name ?? __('General')) as $departmentName => $group)
                                    <optgroup label="{{ $departmentName }}">
                                        @foreach ($group as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('category_id')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="ticket-priority" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ __('Priority') }}
                            </label>
                            <select
                                id="ticket-priority"
                                wire:model="priority"
                                required
                                class="h-10 w-full rounded-lg border-slate-200 bg-white text-sm text-slate-800 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                            >
                                @foreach ($priorities as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                            @error('priority')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="ticket-description" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            {{ __('Description') }}
                        </label>
                        <textarea
                            id="ticket-description"
                            wire:model="description"
                            rows="8"
                            required
                            maxlength="5000"
                            placeholder="{{ __('What happened, what you expected, and any error messages you saw.') }}"
                            class="w-full rounded-lg border-slate-200 bg-white text-sm leading-relaxed text-slate-800 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200"
                        ></textarea>
                        @error('description')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="ticket-attachments" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            {{ __('Attachments') }}
                        </label>
                        <input
                            id="ticket-attachments"
                            type="file"
                            wire:model="attachments"
                            multiple
                            class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-white text-xs text-slate-600 file:me-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300 dark:file:bg-slate-700 dark:file:text-slate-200"
                        >
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            <span wire:loading wire:target="attachments">{{ __('Uploading…') }}</span>
                            <span wire:loading.remove wire:target="attachments">{{ __('Up to 5 files, 10 MB each. Screenshots and logs help a lot.') }}</span>
                        </p>
                        @error('attachments')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                        @foreach ($errors->get('attachments.*') as $message)
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @endforeach
                    </div>
                </div>
            </x-panel>
        </div>

        <div class="space-y-4">
            <x-panel :title="__('Before you submit')">
                <ul class="space-y-3 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    <li class="flex gap-2">
                        <x-nav-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                        <span>{{ __('One problem per ticket keeps the history easy to follow.') }}</span>
                    </li>
                    <li class="flex gap-2">
                        <x-nav-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                        <span>{{ __('Include error text or a screenshot when you can.') }}</span>
                    </li>
                    <li class="flex gap-2">
                        <x-nav-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                        <span>{{ __('Response and resolution targets follow the priority you choose.') }}</span>
                    </li>
                </ul>
            </x-panel>

            <div class="flex flex-col gap-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="save"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-950"
                >
                    <x-nav-icon name="check" class="h-4 w-4" />
                    <span wire:loading.remove wire:target="save">{{ __('Submit ticket') }}</span>
                    <span wire:loading wire:target="save">{{ __('Submitting…') }}</span>
                </button>

                <a
                    href="{{ route('tickets.index') }}"
                    class="inline-flex w-full items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    {{ __('Cancel') }}
                </a>
            </div>
        </div>
    </form>
</div>
