<x-app-layout>
    <x-slot name="title">{{ __('Edit :name', ['name' => $department->name]) }}</x-slot>

    <div class="mb-4">
        <a href="{{ route('departments.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
            <x-nav-icon name="arrow-left" class="h-3.5 w-3.5" />
            {{ __('Back to departments') }}
        </a>
    </div>

    <x-page-header :title="$department->name" :description="__('Update the department details and availability.')" :eyebrow="__('Administration')" />

    <form method="POST" action="{{ route('departments.update', $department) }}">
        @csrf
        @method('PATCH')
        @include('departments._form')
    </form>

    <form method="POST" action="{{ route('departments.destroy', $department) }}" class="mt-4" onsubmit="return confirm('{{ __('Delete this department? This cannot be undone.') }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-xs font-semibold text-rose-600 transition hover:text-rose-500 dark:text-rose-400">
            {{ __('Delete department') }}
        </button>
    </form>
</x-app-layout>
