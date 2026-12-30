<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use RaviMakes\RbacPro\Contracts\PermissionContract;
use RaviMakes\RbacPro\Contracts\RbacRegistrarContract;
use RaviMakes\RbacPro\Contracts\RoleContract;
use RaviMakes\RbacPro\Exceptions\CircularRoleHierarchyException;
use RaviMakes\RbacPro\Exceptions\RoleDoesNotExistException;
use RaviMakes\RbacPro\Support\WildcardMatcher;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property ?string $description
 * @property bool $is_system
 */
class Role extends Model implements RoleContract
{
    protected $guarded = ['id'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function getTable(): string
    {
        return (string) config('rbac-pro.table_names.roles', parent::getTable());
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            app(RbacRegistrarContract::class)->forgetCachedPermissions();
        });

        static::deleted(function (): void {
            app(RbacRegistrarContract::class)->forgetCachedPermissions();
        });
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        /** @var class-string<Permission> $permissionModel */
        $permissionModel = (string) config('rbac-pro.models.permission', Permission::class);

        return $this->belongsToMany(
            $permissionModel,
            (string) config('rbac-pro.table_names.role_has_permissions', 'role_has_permissions'),
            'role_id',
            'permission_id'
        );
    }

    /**
     * @return BelongsToMany<static, $this>
     */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(
            static::class,
            (string) config('rbac-pro.table_names.role_hierarchy', 'role_hierarchy'),
            'child_role_id',
            'parent_role_id'
        );
    }

    /**
     * @return BelongsToMany<static, $this>
     */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(
            static::class,
            (string) config('rbac-pro.table_names.role_hierarchy', 'role_hierarchy'),
            'parent_role_id',
            'child_role_id'
        );
    }

    public static function findByName(string $name, ?string $guardName = null): self
    {
        $guardName ??= config('auth.defaults.guard', 'web');

        $role = static::query()
            ->where('name', $name)
            ->where('guard_name', $guardName)
            ->first();

        if (! $role instanceof self) {
            throw RoleDoesNotExistException::named($name, (string) $guardName);
        }

        return $role;
    }

    public static function findOrCreate(
        string $name,
        ?string $guardName = null,
        ?string $description = null,
        bool $isSystem = false,
    ): self {
        $guardName ??= config('auth.defaults.guard', 'web');

        $role = static::query()
            ->where('name', $name)
            ->where('guard_name', $guardName)
            ->first();

        if ($role instanceof self) {
            return $role;
        }

        /** @var self */
        return static::query()->create([
            'name' => $name,
            'guard_name' => $guardName,
            'description' => $description,
            'is_system' => $isSystem,
        ]);
    }

    public function givePermissionTo(string|PermissionContract ...$permissions): self
    {
        $permissionIds = $this->resolvePermissionIds($permissions);

        $this->permissions()->syncWithoutDetaching($permissionIds);
        app(RbacRegistrarContract::class)->forgetCachedPermissions();

        return $this;
    }

    public function revokePermissionTo(string|PermissionContract ...$permissions): self
    {
        $permissionIds = $this->resolvePermissionIds($permissions);

        $this->permissions()->detach($permissionIds);
        app(RbacRegistrarContract::class)->forgetCachedPermissions();

        return $this;
    }

    /**
     * @param  array<int, string|PermissionContract>  $permissions
     */
    public function syncPermissions(array $permissions): self
    {
        $permissionIds = $this->resolvePermissionIds($permissions);

        $this->permissions()->sync($permissionIds);
        app(RbacRegistrarContract::class)->forgetCachedPermissions();

        return $this;
    }

    /**
     * Inherit permissions from a parent role (with cycle detection).
     */
    public function inheritFrom(string|self $parentRole): self
    {
        $parent = $parentRole instanceof self
            ? $parentRole
            : static::findByName($parentRole, $this->guard_name);

        if ($parent->getKey() === $this->getKey()) {
            throw CircularRoleHierarchyException::detected($parent->name, $this->name);
        }

        // Prevent cycles: if $this is already an ancestor of $parent, adding $parent -> $this creates a cycle.
        $parentAncestors = $parent->getAncestorRoleIds();
        if (in_array($this->getKey(), $parentAncestors, true)) {
            throw CircularRoleHierarchyException::detected($parent->name, $this->name);
        }

        $this->parents()->syncWithoutDetaching([$parent->getKey()]);
        app(RbacRegistrarContract::class)->forgetCachedPermissions();

        return $this;
    }

    public function detachParent(string|self $parentRole): self
    {
        $parent = $parentRole instanceof self
            ? $parentRole
            : static::findByName($parentRole, $this->guard_name);

        $this->parents()->detach($parent->getKey());
        app(RbacRegistrarContract::class)->forgetCachedPermissions();

        return $this;
    }

    /**
     * @return array<int, int>
     */
    public function getAncestorRoleIds(): array
    {
        $visited = [];
        $queue = [$this->getKey()];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            /** @var self|null $current */
            $current = static::query()->with('parents:id')->find($currentId);
            if ($current === null) {
                continue;
            }

            foreach ($current->parents as $parent) {
                $parentId = (int) $parent->getKey();
                if (! in_array($parentId, $visited, true)) {
                    $visited[] = $parentId;
                    $queue[] = $parentId;
                }
            }
        }

        return $visited;
    }

    /**
     * @return Collection<int, static>
     */
    public function getAllInheritedRoles(): Collection
    {
        $ancestorIds = $this->getAncestorRoleIds();

        if ($ancestorIds === []) {
            return new Collection;
        }

        return static::query()->whereIn('id', $ancestorIds)->get();
    }

    /**
     * @return array<int, string>
     */
    public function getAllPermissionNames(): array
    {
        $roleIds = array_merge([(int) $this->getKey()], $this->getAncestorRoleIds());

        /** @var array<int, string> $names */
        $names = static::query()
            ->whereIn('id', $roleIds)
            ->with('permissions:id,name')
            ->get()
            ->flatMap(fn (self $role) => $role->permissions->pluck('name'))
            ->unique()
            ->values()
            ->all();

        return $names;
    }

    public function hasPermissionTo(string|PermissionContract $permission): bool
    {
        $permissionName = $permission instanceof PermissionContract
            ? $permission->getName()
            : $permission;

        $allPermissions = $this->getAllPermissionNames();

        if ((bool) config('rbac-pro.enable_wildcard_permission', true)) {
            return WildcardMatcher::matchesAny($permissionName, $allPermissions);
        }

        return in_array($permissionName, $allPermissions, true);
    }

    /**
     * @param  array<int, string|PermissionContract>  $permissions
     * @return array<int, int|string>
     */
    private function resolvePermissionIds(array $permissions): array
    {
        $permissionModel = (string) config('rbac-pro.models.permission', Permission::class);
        $ids = [];

        foreach ($permissions as $permission) {
            if ($permission instanceof PermissionContract) {
                $ids[] = $permission->getKey();
            } else {
                /** @var Permission $found */
                $found = $permissionModel::findByName($permission, $this->guard_name);
                $ids[] = $found->getKey();
            }
        }

        return array_values(array_unique($ids));
    }
}
