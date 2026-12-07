<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionEnum;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Mirror the Permission enum into the database, then give each role the
     * permissions it ships with. Safe to run repeatedly: rows are matched by
     * name and defaults are attached without detaching custom grants.
     */
    public function run(): void
    {
        foreach (PermissionEnum::cases() as $permission) {
            Permission::query()->updateOrCreate(
                ['name' => $permission->value],
                ['label' => $permission->label(), 'group_name' => $permission->group()],
            );
        }

        Role::query()->get()->each(function (Role $role): void {
            $ids = collect(PermissionEnum::defaultsForRole($role->name))
                ->map(fn (PermissionEnum $permission) => Permission::query()
                    ->where('name', $permission->value)
                    ->value('id'))
                ->filter()
                ->all();

            $role->permissions()->syncWithoutDetaching($ids);
            $role->unsetRelation('permissions');
        });
    }
}
