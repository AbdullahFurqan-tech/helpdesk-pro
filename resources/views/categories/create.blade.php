<x-app-layout>
    <x-slot name="title">{{ __('New category') }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('categories.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
            <x-nav-icon name="arrow-left" class="h-3.5 w-3.5" />
            {{ __('Back to categories') }}
        </a>
    </div>

    <x-page-header :title="__('New category')" :description="__('Give requesters a clear way to describe their request.')" :eyebrow="__('Administration')" />

    <form method="POST" action="{{ route('categories.store') }}">
        @csrf
        @include('categories._form')
    </form>
</x-app-layout>
