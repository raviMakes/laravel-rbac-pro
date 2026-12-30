<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;

interface RoleContract
{
    public static function findByName(string $name, ?string $guardName = null): self;

    public static function findOrCreate(string $name, ?string $guardName = null, ?string $description = null, bool $isSystem = false): self;

    public function getName(): string;

    /**
     * @return mixed
     */
    public function getKey();

    /**
     * @return BelongsToMany<Permission, covariant Model>
     */
    public function permissions(): BelongsToMany;

    /**
     * @return BelongsToMany<covariant Role, covariant Model>
     */
    public function parents(): BelongsToMany;

    /**
     * @return BelongsToMany<covariant Role, covariant Model>
     */
    public function children(): BelongsToMany;

    public function hasPermissionTo(string|PermissionContract $permission): bool;

    /**
     * @return array<int, string>
     */
    public function getAllPermissionNames(): array;
}
