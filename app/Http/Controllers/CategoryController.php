<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Department;
use App\Support\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Category::class);

        $department = $request->integer('department') ?: null;

        return view('categories.index', [
            'categories' => Category::query()
                ->with('department')
                ->withCount('tickets')
                ->when($department, fn ($query) => $query->where('department_id', $department))
                ->orderBy('name')
                ->get(),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'selectedDepartment' => $department,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Category::class);

        return view('categories.create', [
            'category' => new Category(['is_active' => true, 'department_id' => $request->integer('department') ?: null]),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        $validated = $this->validateCategory($request);

        $category = Category::query()->create($validated + ['slug' => $this->uniqueSlug($validated['name'])]);

        AuditLogger::record('category.created', $category, __(':admin created the :name category.', [
            'admin' => $request->user()->name,
            'name' => $category->name,
        ]));

        return redirect()
            ->route('categories.index')
            ->with('success', __(':name has been created.', ['name' => $category->name]));
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('categories.edit', [
            'category' => $category,
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $validated = $this->validateCategory($request, $category);

        if ($category->name !== $validated['name']) {
            $validated['slug'] = $this->uniqueSlug($validated['name'], $category);
        }

        $category->update($validated);

        AuditLogger::record('category.updated', $category, __(':admin updated the :name category.', [
            'admin' => $request->user()->name,
            'name' => $category->name,
        ]));

        return redirect()
            ->route('categories.index')
            ->with('success', __(':name has been updated.', ['name' => $category->name]));
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        if ($category->tickets()->exists()) {
            return back()->with('error', __(':name is still used by tickets. Deactivate it instead.', [
                'name' => $category->name,
            ]));
        }

        $name = $category->name;
        $category->delete();

        AuditLogger::record('category.deleted', null, __(':admin deleted the :name category.', [
            'admin' => $request->user()->name,
            'name' => $name,
        ]));

        return redirect()
            ->route('categories.index')
            ->with('success', __(':name has been deleted.', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories', 'name')->ignore($category?->id)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['department_id'] = $validated['department_id'] ?? null;
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    private function uniqueSlug(string $name, ?Category $ignore = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Category::query()
            ->where('slug', $slug)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
