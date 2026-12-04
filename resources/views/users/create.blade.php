<x-app-layout>
    <x-slot name="title">{{ __('Add user') }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
            <x-nav-icon name="arrow-left" class="h-3.5 w-3.5" />
            {{ __('Back to users') }}
        </a>
    </div>

    <x-page-header
        :title="__('Add a user')"
        :description="__('Create an agent or customer account and set what they can reach.')"
        :eyebrow="__('Administration')"
    />

    <form method="POST" action="{{ route('users.store') }}">
        @csrf
        @include('users._form')
    </form>
</x-app-layout>
