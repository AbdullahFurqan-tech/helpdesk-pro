<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ManageUsers);
    }

    /**
     * The account directory doubles as customer history, which staff may read.
     */
    public function view(User $user, User $target): bool
    {
        return $user->hasAnyPermission([
            Permission::ManageUsers,
            Permission::ViewAllTickets,
            Permission::ViewAssignedTickets,
        ]);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ManageUsers);
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermission(Permission::ManageUsers);
    }
}
