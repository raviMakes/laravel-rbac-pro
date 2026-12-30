<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Traits;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use RaviMakes\RbacPro\Contracts\PermissionContract;
use RaviMakes\RbacPro\Contracts\RbacRegistrarContract;
use RaviMakes\RbacPro\Contracts\RoleContract;
use RaviMakes\RbacPro\Events\PermissionDenied;
use RaviMakes\RbacPro\Events\PermissionGranted;
use RaviMakes\RbacPro\Events\RoleAssigned;
use RaviMakes\RbacPro\Events\RoleRevoked;
use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;
use RaviMakes\RbacPro\RbacRegistrar;
use RaviMakes\RbacPro\Support\ScopeResolver;

trait HasRolesAndPermissions
{
    public function roles(): MorphToMany
    {
        return $this->morphToMany(
            (string) config('rbac-pro.models.role', Role::class),
            'model',
            (string) config('rbac-pro.table_names.model_has_roles', 'model_has_roles'),
            (string) config('rbac-pro.column_names.model_morph_key', 'model_id'),
            'role_id'
        )->withPivot(['scope_type', (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id'), 'expires_at']);
    }

    public function permissions(): MorphToMany
    {
        return $this->morphToMany(
            (string) config('rbac-pro.models.permission', Permission::class),
            'model',
            (string) config('rbac-pro.table_names.model_has_permissions', 'model_has_permissions'),
            (string) config('rbac-pro.column_names.model_morph_key', 'model_id'),
            'permission_id'
        )->withPivot(['scope_type', (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id'), 'is_forbidden', 'expires_at']);
    }

    public function assignRole(
        string|RoleContract $role,
        Model|int|string|null $scope = null,
        ?DateTimeInterface $expiresAt = null,
    ): static {
        $roleModel = $this->resolveRole($role);
        [$scopeType, $scopeId] = ScopeResolver::resolve($scope);

        $table = (string) config('rbac-pro.table_names.model_has_roles', 'model_has_roles');
        $modelKey = (string) config('rbac-pro.column_names.model_morph_key', 'model_id');
        $scopeKey = (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id');

        $attributes = [
            'role_id' => $roleModel->getKey(),
            'model_type' => $this->getMorphClass(),
            $modelKey => (string) $this->getKey(),
            'scope_type' => $scopeType,
            $scopeKey => $scopeId,
        ];

        $this->upsertAssignment($table, $attributes, [
            'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
            'updated_at' => now()->toDateTimeString(),
        ]);

        app(RbacRegistrarContract::class)->forgetUserCache($this);

        if ((bool) config('rbac-pro.events_enabled', true)) {
            event(new RoleAssigned($this, $roleModel, $scope, $expiresAt));
        }

        return $this;
    }

    public function removeRole(
        string|RoleContract $role,
        Model|int|string|null $scope = null,
    ): static {
        $roleModel = $this->resolveRole($role);
        [$scopeType, $scopeId] = ScopeResolver::resolve($scope);

        $table = (string) config('rbac-pro.table_names.model_has_roles', 'model_has_roles');
        $modelKey = (string) config('rbac-pro.column_names.model_morph_key', 'model_id');
        $scopeKey = (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id');

        $query = DB::table($table)
            ->where('role_id', $roleModel->getKey())
            ->where('model_type', $this->getMorphClass())
            ->where($modelKey, (string) $this->getKey());

        $this->whereScopeEquals($query, $scopeKey, $scopeType, $scopeId)->delete();

        app(RbacRegistrarContract::class)->forgetUserCache($this);

        if ((bool) config('rbac-pro.events_enabled', true)) {
            event(new RoleRevoked($this, $roleModel, $scope));
        }

        return $this;
    }

    /**
     * @param  array<int, string|RoleContract>  $roles
     */
    public function syncRoles(array $roles, Model|int|string|null $scope = null): static
    {
        [$scopeType, $scopeId] = ScopeResolver::resolve($scope);
        $table = (string) config('rbac-pro.table_names.model_has_roles', 'model_has_roles');
        $modelKey = (string) config('rbac-pro.column_names.model_morph_key', 'model_id');
        $scopeKey = (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id');

        $query = DB::table($table)
            ->where('model_type', $this->getMorphClass())
            ->where($modelKey, (string) $this->getKey());

        $this->whereScopeEquals($query, $scopeKey, $scopeType, $scopeId)->delete();

        foreach ($roles as $role) {
            $this->assignRole($role, $scope);
        }

        return $this;
    }

    /**
     * @param  string|array<int, string|RoleContract>|RoleContract  $roles
     */
    public function hasRole(
        string|array|RoleContract $roles,
        Model|int|string|null $scope = null,
    ): bool {
        if (is_array($roles)) {
            return $this->hasAnyRole($roles, $scope);
        }

        $roleName = $roles instanceof RoleContract ? $roles->getName() : $roles;

        /** @var RbacRegistrar $registrar */
        $registrar = app(RbacRegistrarContract::class);

        return $registrar->hasActiveRole($this, $roleName, $scope, $this->getGuardName());
    }

    /**
     * @param  array<int, string|RoleContract>  $roles
     */
    public function hasAnyRole(array $roles, Model|int|string|null $scope = null): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role, $scope)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string|RoleContract>  $roles
     */
    public function hasAllRoles(array $roles, Model|int|string|null $scope = null): bool
    {
        foreach ($roles as $role) {
            if (! $this->hasRole($role, $scope)) {
                return false;
            }
        }

        return true;
    }

    public function givePermissionTo(
        string|PermissionContract $permission,
        Model|int|string|null $scope = null,
        ?DateTimeInterface $expiresAt = null,
    ): static {
        $permissionModel = $this->resolvePermission($permission);
        $this->setDirectPermission($permissionModel, $scope, forbidden: false, expiresAt: $expiresAt);

        if ((bool) config('rbac-pro.events_enabled', true)) {
            event(new PermissionGranted($this, $permissionModel, $scope, $expiresAt));
        }

        return $this;
    }

    public function revokePermissionTo(
        string|PermissionContract $permission,
        Model|int|string|null $scope = null,
    ): static {
        $permissionModel = $this->resolvePermission($permission);
        $this->deleteDirectPermission($permissionModel, $scope);

        return $this;
    }

    public function forbidPermissionTo(
        string|PermissionContract $permission,
        Model|int|string|null $scope = null,
        ?DateTimeInterface $expiresAt = null,
    ): static {
        $permissionModel = $this->resolvePermission($permission);
        $this->setDirectPermission($permissionModel, $scope, forbidden: true, expiresAt: $expiresAt);

        if ((bool) config('rbac-pro.events_enabled', true)) {
            event(new PermissionDenied($this, $permissionModel, $scope, $expiresAt));
        }

        return $this;
    }

    public function unforbidPermissionTo(
        string|PermissionContract $permission,
        Model|int|string|null $scope = null,
    ): static {
        return $this->revokePermissionTo($permission, $scope);
    }

    public function hasPermissionTo(
        string|PermissionContract $permission,
        Model|int|string|null $scope = null,
    ): bool {
        return app(RbacRegistrarContract::class)->checkPermission(
            $this,
            $permission,
            $scope,
            $this->getGuardName()
        );
    }

    /**
     * @param  array<int, string|PermissionContract>  $permissions
     */
    public function hasAnyPermission(array $permissions, Model|int|string|null $scope = null): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermissionTo($permission, $scope)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string|PermissionContract>  $permissions
     */
    public function hasAllPermissions(array $permissions, Model|int|string|null $scope = null): bool
    {
        foreach ($permissions as $permission) {
            if (! $this->hasPermissionTo($permission, $scope)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, string>
     */
    public function getEffectivePermissions(Model|int|string|null $scope = null): array
    {
        return app(RbacRegistrarContract::class)->getEffectivePermissions(
            $this,
            $scope,
            $this->getGuardName()
        );
    }

    /**
     * @return array<int, string>
     */
    public function getForbiddenPermissions(Model|int|string|null $scope = null): array
    {
        return app(RbacRegistrarContract::class)->getForbiddenPermissions(
            $this,
            $scope,
            $this->getGuardName()
        );
    }

    /**
     * @return array<int, string>
     */
    public function getRoleNames(Model|int|string|null $scope = null): array
    {
        /** @var RbacRegistrar $registrar */
        $registrar = app(RbacRegistrarContract::class);

        return $registrar->getActiveRoleNames($this, $scope, $this->getGuardName());
    }

    protected function getGuardName(): string
    {
        if (property_exists($this, 'guard_name') && is_string($this->guard_name)) {
            return $this->guard_name;
        }

        return (string) config('auth.defaults.guard', 'web');
    }

    private function resolveRole(string|RoleContract $role): RoleContract
    {
        if ($role instanceof RoleContract) {
            return $role;
        }

        $roleModel = (string) config('rbac-pro.models.role', Role::class);

        return $roleModel::findByName($role, $this->getGuardName());
    }

    private function resolvePermission(string|PermissionContract $permission): PermissionContract
    {
        if ($permission instanceof PermissionContract) {
            return $permission;
        }

        $permissionModel = (string) config('rbac-pro.models.permission', Permission::class);

        return $permissionModel::findByName($permission, $this->getGuardName());
    }

    private function setDirectPermission(
        PermissionContract $permission,
        Model|int|string|null $scope,
        bool $forbidden,
        ?DateTimeInterface $expiresAt,
    ): void {
        [$scopeType, $scopeId] = ScopeResolver::resolve($scope);
        $table = (string) config('rbac-pro.table_names.model_has_permissions', 'model_has_permissions');
        $modelKey = (string) config('rbac-pro.column_names.model_morph_key', 'model_id');
        $scopeKey = (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id');

        $attributes = [
            'permission_id' => $permission->getKey(),
            'model_type' => $this->getMorphClass(),
            $modelKey => (string) $this->getKey(),
            'scope_type' => $scopeType,
            $scopeKey => $scopeId,
        ];

        $this->upsertAssignment($table, $attributes, [
            'is_forbidden' => $forbidden,
            'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
            'updated_at' => now()->toDateTimeString(),
        ]);

        app(RbacRegistrarContract::class)->forgetUserCache($this);
    }

    private function deleteDirectPermission(
        PermissionContract $permission,
        Model|int|string|null $scope,
    ): void {
        [$scopeType, $scopeId] = ScopeResolver::resolve($scope);
        $table = (string) config('rbac-pro.table_names.model_has_permissions', 'model_has_permissions');
        $modelKey = (string) config('rbac-pro.column_names.model_morph_key', 'model_id');
        $scopeKey = (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id');

        $query = DB::table($table)
            ->where('permission_id', $permission->getKey())
            ->where('model_type', $this->getMorphClass())
            ->where($modelKey, (string) $this->getKey());

        $this->whereScopeEquals($query, $scopeKey, $scopeType, $scopeId)->delete();

        app(RbacRegistrarContract::class)->forgetUserCache($this);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $values
     */
    private function upsertAssignment(string $table, array $attributes, array $values): void
    {
        $query = DB::table($table);
        foreach ($attributes as $column => $value) {
            if ($value === null) {
                $query->whereNull($column);
            } else {
                $query->where($column, $value);
            }
        }

        if ($query->exists()) {
            $query->update($values);

            return;
        }

        DB::table($table)->insert(array_merge($attributes, $values, [
            'created_at' => now()->toDateTimeString(),
        ]));
    }

    private function whereScopeEquals(
        Builder $query,
        string $scopeKey,
        ?string $scopeType,
        ?string $scopeId,
    ): Builder {
        if ($scopeType === null || $scopeId === null) {
            return $query->whereNull('scope_type')->whereNull($scopeKey);
        }

        return $query->where('scope_type', $scopeType)->where($scopeKey, $scopeId);
    }
}
