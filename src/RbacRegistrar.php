<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RaviMakes\RbacPro\Contracts\PermissionContract;
use RaviMakes\RbacPro\Contracts\RbacRegistrarContract;
use RaviMakes\RbacPro\Models\Role;
use RaviMakes\RbacPro\Support\PermissionCache;
use RaviMakes\RbacPro\Support\ScopeResolver;
use RaviMakes\RbacPro\Support\WildcardMatcher;

class RbacRegistrar implements RbacRegistrarContract
{
    public function __construct(
        private readonly PermissionCache $cache,
    ) {}

    public function forgetCachedPermissions(): void
    {
        $this->cache->forgetAll();
    }

    public function forgetUserCache(Model $model): void
    {
        $this->cache->forgetUser($model);
    }

    /**
     * @return array<int, string>
     */
    public function getEffectivePermissions(
        Model $model,
        Model|int|string|null $scope = null,
        ?string $guardName = null,
    ): array {
        $guardName ??= (string) config('auth.defaults.guard', 'web');

        return $this->cache->rememberForUser(
            $model,
            'effective_permissions',
            $scope,
            $guardName,
            function () use ($model, $scope, $guardName): array {
                $direct = $this->queryDirectPermissions($model, $scope, $guardName, forbidden: false);
                $roleIds = $this->queryActiveRoleIds($model, $scope, $guardName);

                $fromRoles = [];
                if ($roleIds !== []) {
                    $roleModel = (string) config('rbac-pro.models.role', Role::class);
                    /** @var Collection<int, Role> $roles */
                    $roles = $roleModel::query()->whereIn('id', $roleIds)->get();

                    foreach ($roles as $role) {
                        $fromRoles = array_merge($fromRoles, $role->getAllPermissionNames());
                    }
                }

                $allowed = array_values(array_unique(array_merge($direct, $fromRoles)));
                $forbidden = $this->getForbiddenPermissions($model, $scope, $guardName);

                return array_values(array_filter(
                    $allowed,
                    fn (string $perm): bool => ! $this->isMatched($perm, $forbidden)
                ));
            }
        );
    }

    /**
     * @return array<int, string>
     */
    public function getForbiddenPermissions(
        Model $model,
        Model|int|string|null $scope = null,
        ?string $guardName = null,
    ): array {
        $guardName ??= (string) config('auth.defaults.guard', 'web');

        return $this->cache->rememberForUser(
            $model,
            'forbidden_permissions',
            $scope,
            $guardName,
            fn (): array => $this->queryDirectPermissions($model, $scope, $guardName, forbidden: true)
        );
    }

    public function checkPermission(
        Model $model,
        string|PermissionContract $permission,
        Model|int|string|null $scope = null,
        ?string $guardName = null,
    ): bool {
        $guardName ??= (string) config('auth.defaults.guard', 'web');
        $permissionName = $permission instanceof PermissionContract
            ? $permission->getName()
            : $permission;

        // 1. Explicit denies always win, even over super-admin or roles.
        $forbidden = $this->getForbiddenPermissions($model, $scope, $guardName);
        if ($this->isMatched($permissionName, $forbidden)) {
            return false;
        }

        // 2. Super-admin bypass (when enabled and not explicitly denied).
        if ((bool) config('rbac-pro.super_admin.enabled', true)) {
            $superAdminRole = (string) config('rbac-pro.super_admin.role', 'super-admin');
            if ($this->hasActiveRole($model, $superAdminRole, $scope, $guardName)) {
                return true;
            }
        }

        // 3. Check effective permissions (direct + role + inherited).
        $effective = $this->getEffectivePermissions($model, $scope, $guardName);

        return $this->isMatched($permissionName, $effective);
    }

    public function hasActiveRole(
        Model $model,
        string $roleName,
        Model|int|string|null $scope = null,
        ?string $guardName = null,
    ): bool {
        $guardName ??= (string) config('auth.defaults.guard', 'web');
        $roleNames = $this->getActiveRoleNames($model, $scope, $guardName);

        return in_array($roleName, $roleNames, true);
    }

    /**
     * @return array<int, string>
     */
    public function getActiveRoleNames(
        Model $model,
        Model|int|string|null $scope = null,
        ?string $guardName = null,
    ): array {
        $guardName ??= (string) config('auth.defaults.guard', 'web');

        return $this->cache->rememberForUser(
            $model,
            'active_roles',
            $scope,
            $guardName,
            function () use ($model, $scope, $guardName): array {
                $roleIds = $this->queryActiveRoleIds($model, $scope, $guardName);
                if ($roleIds === []) {
                    return [];
                }

                $roleModel = (string) config('rbac-pro.models.role', Role::class);

                /** @var array<int, string> */
                return $roleModel::query()
                    ->whereIn('id', $roleIds)
                    ->pluck('name')
                    ->all();
            }
        );
    }

    /**
     * @return array<int, int>
     */
    private function queryActiveRoleIds(
        Model $model,
        Model|int|string|null $scope,
        string $guardName,
    ): array {
        $table = (string) config('rbac-pro.table_names.model_has_roles', 'model_has_roles');
        $rolesTable = (string) config('rbac-pro.table_names.roles', 'roles');
        $modelKey = (string) config('rbac-pro.column_names.model_morph_key', 'model_id');
        $scopeKey = (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id');

        [$scopeType, $scopeId] = ScopeResolver::resolve($scope);
        $now = now()->toDateTimeString();

        $query = DB::table($table)
            ->join($rolesTable, "{$rolesTable}.id", '=', "{$table}.role_id")
            ->where("{$table}.model_type", $model->getMorphClass())
            ->where("{$table}.{$modelKey}", (string) $model->getKey())
            ->where("{$rolesTable}.guard_name", $guardName)
            ->where(function ($q) use ($table, $now): void {
                $q->whereNull("{$table}.expires_at")
                    ->orWhere("{$table}.expires_at", '>', $now);
            });

        $this->applyScopeFilter($query, $table, $scopeKey, $scopeType, $scopeId);

        /** @var array<int, int> */
        return $query->pluck("{$table}.role_id")
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function queryDirectPermissions(
        Model $model,
        Model|int|string|null $scope,
        string $guardName,
        bool $forbidden,
    ): array {
        $table = (string) config('rbac-pro.table_names.model_has_permissions', 'model_has_permissions');
        $permissionsTable = (string) config('rbac-pro.table_names.permissions', 'permissions');
        $modelKey = (string) config('rbac-pro.column_names.model_morph_key', 'model_id');
        $scopeKey = (string) config('rbac-pro.column_names.scope_morph_key', 'scope_id');

        [$scopeType, $scopeId] = ScopeResolver::resolve($scope);
        $now = now()->toDateTimeString();

        $query = DB::table($table)
            ->join($permissionsTable, "{$permissionsTable}.id", '=', "{$table}.permission_id")
            ->where("{$table}.model_type", $model->getMorphClass())
            ->where("{$table}.{$modelKey}", (string) $model->getKey())
            ->where("{$permissionsTable}.guard_name", $guardName)
            ->where("{$table}.is_forbidden", $forbidden)
            ->where(function ($q) use ($table, $now): void {
                $q->whereNull("{$table}.expires_at")
                    ->orWhere("{$table}.expires_at", '>', $now);
            });

        $this->applyScopeFilter($query, $table, $scopeKey, $scopeType, $scopeId);

        /** @var array<int, string> */
        return $query->pluck("{$permissionsTable}.name")
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  \Illuminate\Database\Query\Builder|Builder<Model>  $query
     */
    private function applyScopeFilter(
        mixed $query,
        string $table,
        string $scopeKey,
        ?string $scopeType,
        ?string $scopeId,
    ): void {
        if ($scopeType === null || $scopeId === null) {
            $query->whereNull("{$table}.scope_type")
                ->whereNull("{$table}.{$scopeKey}");

            return;
        }

        // Include both global assignments (null scope) and exact scope assignments.
        $query->where(function ($q) use ($table, $scopeKey, $scopeType, $scopeId): void {
            $q->where(function ($global) use ($table, $scopeKey): void {
                $global->whereNull("{$table}.scope_type")
                    ->whereNull("{$table}.{$scopeKey}");
            })->orWhere(function ($scoped) use ($table, $scopeKey, $scopeType, $scopeId): void {
                $scoped->where("{$table}.scope_type", $scopeType)
                    ->where("{$table}.{$scopeKey}", $scopeId);
            });
        });
    }

    /**
     * @param  array<int, string>  $patterns
     */
    private function isMatched(string $permission, array $patterns): bool
    {
        if ($patterns === []) {
            return false;
        }

        if ((bool) config('rbac-pro.enable_wildcard_permission', true)) {
            return WildcardMatcher::matchesAny($permission, $patterns);
        }

        return in_array($permission, $patterns, true);
    }
}
