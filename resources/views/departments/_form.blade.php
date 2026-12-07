@php
    $editing = $department->exists;
    $inputClass = 'h-10 w-full rounded-lg border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200';
@endphp

<div class="grid gap-4 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <x-panel :title="__('Department details')">
            <div class="space-y-4">
                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Name') }}</label>
                    <input id="name" name="name" type="text" required maxlength="80" value="{{ old('name', $department->name) }}" class="{{ $inputClass }}">
                    @error('name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Shared inbox') }}</label>
                    <input id="email" name="email" type="email" maxlength="190" value="{{ old('email', $department->email) }}" placeholder="{{ __('support@example.com') }}" class="{{ $inputClass }}">
                    @error('email')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="description" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Description') }}</label>
                    <textarea id="description" name="description" rows="4" maxlength="500" class="w-full rounded-lg border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">{{ old('description', $department->description) }}</textarea>
                    @error('description')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>
            </div>
        </x-panel>
    </div>

    <div class="space-y-4">
        <x-panel :title="__('Availability')">
            <label class="flex items-start gap-2.5">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $department->is_active ?? true)) class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800">
                <span>
                    <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Accept new tickets') }}</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Inactive departments stay visible but stop taking new work.') }}</span>
                </span>
            </label>
        </x-panel>

        <div class="flex flex-col gap-2">
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500">
                <x-nav-icon name="check" class="h-4 w-4" />
                {{ $editing ? __('Save changes') : __('Create department') }}
            </button>

            <a href="{{ route('departments.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                {{ __('Cancel') }}
            </a>
        </div>
    </div>
</div>
