<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ManageRoles);
    }

    /**
     * The administrator role always holds every permission, so its matrix is
     * read-only. Otherwise an admin could lock the whole desk out.
     */
    public function update(User $user, Role $role): bool
    {
        return $user->hasPermission(Permission::ManageRoles) && ! $role->isAdminRole();
    }
}
