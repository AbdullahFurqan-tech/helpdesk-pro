<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Ticket;
use App\Support\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Department::class);

        return view('departments.index', [
            'departments' => Department::query()
                ->withCount(['users', 'categories', 'tickets'])
                ->with(['categories' => fn ($query) => $query->orderBy('name')->limit(5)])
                ->orderBy('name')
                ->get(),
            'unassignedTickets' => Ticket::query()->whereNull('department_id')->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Department::class);

        return view('departments.create', [
            'department' => new Department(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Department::class);

        $validated = $this->validateDepartment($request);

        $department = Department::query()->create($validated + ['slug' => $this->uniqueSlug($validated['name'])]);

        AuditLogger::record('department.created', $department, __(':admin created the :name department.', [
            'admin' => $request->user()->name,
            'name' => $department->name,
        ]));

        return redirect()
            ->route('departments.index')
            ->with('success', __(':name has been created.', ['name' => $department->name]));
    }

    public function edit(Department $department): View
    {
        $this->authorize('update', $department);

        return view('departments.edit', [
            'department' => $department,
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $validated = $this->validateDepartment($request, $department);

        if ($department->name !== $validated['name']) {
            $validated['slug'] = $this->uniqueSlug($validated['name'], $department);
        }

        $department->update($validated);

        AuditLogger::record('department.updated', $department, __(':admin updated the :name department.', [
            'admin' => $request->user()->name,
            'name' => $department->name,
        ]));

        return redirect()
            ->route('departments.index')
            ->with('success', __(':name has been updated.', ['name' => $department->name]));
    }

    public function destroy(Request $request, Department $department): RedirectResponse
    {
        $this->authorize('delete', $department);

        if ($department->tickets()->exists()) {
            return back()->with('error', __(':name still has tickets. Move or close them before deleting the department.', [
                'name' => $department->name,
            ]));
        }

        $name = $department->name;
        $department->delete();

        AuditLogger::record('department.deleted', null, __(':admin deleted the :name department.', [
            'admin' => $request->user()->name,
            'name' => $name,
        ]));

        return redirect()
            ->route('departments.index')
            ->with('success', __(':name has been deleted.', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDepartment(Request $request, ?Department $department = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('departments', 'name')->ignore($department?->id)],
            'email' => ['nullable', 'email', 'max:190'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    private function uniqueSlug(string $name, ?Department $ignore = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Department::query()
            ->where('slug', $slug)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
