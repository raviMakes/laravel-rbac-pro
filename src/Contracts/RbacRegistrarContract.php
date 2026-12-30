<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Contracts;

use Illuminate\Database\Eloquent\Model;

interface RbacRegistrarContract
{
    public function forgetCachedPermissions(): void;

    public function forgetUserCache(Model $model): void;

    /**
     * @return array<int, string>
     */
    public function getEffectivePermissions(Model $model, Model|int|string|null $scope = null, ?string $guardName = null): array;

    /**
     * @return array<int, string>
     */
    public function getForbiddenPermissions(Model $model, Model|int|string|null $scope = null, ?string $guardName = null): array;

    public function checkPermission(Model $model, string|PermissionContract $permission, Model|int|string|null $scope = null, ?string $guardName = null): bool;
}
