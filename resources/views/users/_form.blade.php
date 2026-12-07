@php
    $editing = isset($user) && $user->exists;
    $inputClass = 'h-10 w-full rounded-lg border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200';
@endphp

<div class="grid gap-4 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <x-panel :title="__('Account details')">
            <div class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Full name') }}</label>
                        <input id="name" name="name" type="text" required maxlength="120" value="{{ old('name', $user->name ?? '') }}" class="{{ $inputClass }}">
                        @error('name')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Email') }}</label>
                        <input id="email" name="email" type="email" required maxlength="190" value="{{ old('email', $user->email ?? '') }}" class="{{ $inputClass }}">
                        @error('email')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="role_id" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Role') }}</label>
                        <select id="role_id" name="role_id" required class="{{ $inputClass }}">
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) old('role_id', $user->role_id ?? '') === (string) $role->id)>{{ $role->label }}</option>
                            @endforeach
                        </select>
                        @error('role_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="department_id" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Department') }}</label>
                        <select id="department_id" name="department_id" class="{{ $inputClass }}">
                            <option value="">{{ __('No department') }}</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) old('department_id', $user->department_id ?? '') === (string) $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                        @error('department_id')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="job_title" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Job title') }}</label>
                    <input id="job_title" name="job_title" type="text" maxlength="120" value="{{ old('job_title', $user->job_title ?? '') }}" placeholder="{{ __('Support Specialist') }}" class="{{ $inputClass }}">
                    @error('job_title')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 dark:border-slate-800">
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                            {{ __('Password') }}
                            @if ($editing)
                                <span class="font-normal text-slate-400 dark:text-slate-500">{{ __('(leave blank to keep)') }}</span>
                            @endif
                        </label>
                        <input id="password" name="password" type="password" @required(! $editing) autocomplete="new-password" class="{{ $inputClass }}">
                        @error('password')<p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Confirm password') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" @required(! $editing) autocomplete="new-password" class="{{ $inputClass }}">
                    </div>
                </div>
            </div>
        </x-panel>
    </div>

    <div class="space-y-4">
        <x-panel :title="__('Access')">
            <label class="flex items-start gap-2.5">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-800">
                <span>
                    <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Account is active') }}</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Deactivated users cannot sign in.') }}</span>
                </span>
            </label>
        </x-panel>

        <div class="flex flex-col gap-2">
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500">
                <x-nav-icon name="check" class="h-4 w-4" />
                {{ $editing ? __('Save changes') : __('Create user') }}
            </button>

            <a href="{{ route('users.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                {{ __('Cancel') }}
            </a>
        </div>
    </div>
</div>
