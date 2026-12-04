<x-app-layout>
    <x-slot name="title">{{ __('New department') }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('departments.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
            <x-nav-icon name="arrow-left" class="h-3.5 w-3.5" />
            {{ __('Back to departments') }}
        </a>
    </div>

    <x-page-header :title="__('New department')" :description="__('Group the people, categories and tickets that belong together.')" :eyebrow="__('Administration')" />

    <form method="POST" action="{{ route('departments.store') }}">
        @csrf
        @include('departments._form')
    </form>
</x-app-layout>
