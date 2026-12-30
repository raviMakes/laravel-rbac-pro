<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use RaviMakes\RbacPro\Models\Role;

interface PermissionContract
{
    public static function findByName(string $name, ?string $guardName = null): self;

    public static function findOrCreate(string $name, ?string $guardName = null, ?string $group = null, ?string $description = null): self;

    public function getName(): string;

    /**
     * @return mixed
     */
    public function getKey();

    /**
     * @return BelongsToMany<Role, covariant Model>
     */
    public function roles(): BelongsToMany;
}
