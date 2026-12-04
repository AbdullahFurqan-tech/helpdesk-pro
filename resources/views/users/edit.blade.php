<x-app-layout>
    <x-slot name="title">{{ __('Edit :name', ['name' => $user->name]) }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
            <x-nav-icon name="arrow-left" class="h-3.5 w-3.5" />
            {{ __('Back to users') }}
        </a>
    </div>

    <x-page-header
        :title="$user->name"
        :description="__('Update the profile, role and access for this account.')"
        :eyebrow="__('Administration')"
    >
        <a href="{{ route('users.show', $user) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
            {{ __('View history') }}
        </a>
    </x-page-header>

    <form method="POST" action="{{ route('users.update', $user) }}">
        @csrf
        @method('PATCH')
        @include('users._form')
    </form>
</x-app-layout>
