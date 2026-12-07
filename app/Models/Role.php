<?php

namespace App\Models;

use App\Enums\Permission as PermissionEnum;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    public const ADMIN = 'admin';

    public const AGENT = 'agent';

    public const REQUESTER = 'requester';

    protected $fillable = [
        'name',
        'label',
        'description',
    ];

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class)->withTimestamps();
    }

    public function isAdminRole(): bool
    {
        return $this->name === self::ADMIN;
    }

    public function isSystemRole(): bool
    {
        return in_array($this->name, [self::ADMIN, self::AGENT, self::REQUESTER], true);
    }

    public function hasPermission(PermissionEnum|string $permission): bool
    {
        $name = $permission instanceof PermissionEnum ? $permission->value : $permission;

        return $this->permissions->contains('name', $name);
    }

    /**
     * Replace the role's permission set.
     *
     * @param  array<int, PermissionEnum|string>  $permissions
     */
    public function syncPermissions(array $permissions): void
    {
        $ids = collect($permissions)
            ->map(fn (PermissionEnum|string $permission) => $permission instanceof PermissionEnum
                ? $permission
                : PermissionEnum::from($permission))
            ->map(fn (PermissionEnum $permission) => Permission::query()->firstOrCreate(
                ['name' => $permission->value],
                ['label' => $permission->label(), 'group_name' => $permission->group()],
            )->getKey())
            ->unique()
            ->values()
            ->all();

        $this->permissions()->sync($ids);
        $this->unsetRelation('permissions');
    }

    /**
     * Restore the permissions this role ships with.
     */
    public function syncDefaultPermissions(): void
    {
        $this->syncPermissions(PermissionEnum::defaultsForRole($this->name));
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return $this->permissions->pluck('name')->all();
    }
}
