<x-app-layout>
    <x-slot name="title">{{ __('Roles & permissions') }}</x-slot>

    <x-page-header
        :title="__('Roles & permissions')"
        :description="__('Decide what each role may do. Policies read these permissions, so the rules are enforced on the server, not just hidden in the interface.')"
        :eyebrow="__('Settings')"
    />

    <div class="mb-4 rounded-2xl border border-slate-200/80 bg-white p-4 text-xs text-slate-600 shadow-sm shadow-slate-900/[0.03] dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
        {{ __('The administrator role always holds every permission and cannot be edited, so it is impossible to lock the desk out of its own administration.') }}
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        @foreach ($roles as $role)
            <x-panel :title="$role->label" :description="$role->description">
                <form method="POST" action="{{ route('settings.roles.update', $role) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    @foreach ($groups as $group => $permissions)
                        <fieldset class="space-y-2.5">
                            <legend class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500">
                                {{ $group }}
                            </legend>

                            @foreach ($permissions as $permission)
                                <label class="flex items-start gap-2.5">
                                    <input
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $permission->value }}"
                                        @checked($role->hasPermission($permission))
                                        @disabled($role->isAdminRole())
                                        class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-60 dark:border-slate-600 dark:bg-slate-800"
                                    >

                                    <span class="min-w-0">
                                        <span class="block text-xs font-medium text-slate-800 dark:text-slate-200">{{ $permission->label() }}</span>
                                        <span class="block text-[11px] leading-snug text-slate-500 dark:text-slate-400">{{ $permission->description() }}</span>
                                        <span class="mt-0.5 block font-mono text-[10px] text-slate-400 dark:text-slate-500">{{ $permission->value }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach

                    <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <span class="text-[11px] text-slate-400 dark:text-slate-500">
                            {{ trans_choice(':count account|:count accounts', $role->users_count) }}
                        </span>

                        @if ($role->isAdminRole())
                            <span class="rounded-md bg-indigo-50 px-2 py-1 text-[10px] font-semibold uppercase tracking-wide text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                {{ __('Full access') }}
                            </span>
                        @else
                            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500">
                                {{ __('Save permissions') }}
                            </button>
                        @endif
                    </div>

                    @error('permissions')
                        <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                    @error('permissions.*')
                        <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </form>
            </x-panel>
        @endforeach
    </div>
</x-app-layout>
