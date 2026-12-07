<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Role;
use App\Support\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Role::class);

        return view('settings.roles', [
            'roles' => Role::query()
                ->with('permissions')
                ->withCount('users')
                ->orderBy('id')
                ->get(),
            'groups' => Permission::grouped(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::enum(Permission::class)],
        ]);

        $before = $role->permissionNames();

        $role->syncPermissions($validated['permissions'] ?? []);

        $after = $role->permissionNames();

        AuditLogger::record('role.updated', $role, __(':admin changed the permissions for :role.', [
            'admin' => $request->user()->name,
            'role' => $role->label,
        ]), [
            'granted' => array_values(array_diff($after, $before)),
            'revoked' => array_values(array_diff($before, $after)),
        ]);

        return back()->with('success', __('Permissions for :role have been updated.', ['role' => $role->label]));
    }
}
