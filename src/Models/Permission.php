<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use RaviMakes\RbacPro\Contracts\PermissionContract;
use RaviMakes\RbacPro\Contracts\RbacRegistrarContract;
use RaviMakes\RbacPro\Exceptions\PermissionDoesNotExistException;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property ?string $group
 * @property ?string $description
 */
class Permission extends Model implements PermissionContract
{
    protected $guarded = ['id'];

    public function getTable(): string
    {
        return (string) config('rbac-pro.table_names.permissions', parent::getTable());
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
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        /** @var class-string<Role> $roleModel */
        $roleModel = (string) config('rbac-pro.models.role', Role::class);

        return $this->belongsToMany(
            $roleModel,
            (string) config('rbac-pro.table_names.role_has_permissions', 'role_has_permissions'),
            'permission_id',
            'role_id'
        );
    }

    public static function findByName(string $name, ?string $guardName = null): self
    {
        $guardName ??= config('auth.defaults.guard', 'web');

        $permission = static::query()
            ->where('name', $name)
            ->where('guard_name', $guardName)
            ->first();

        if (! $permission instanceof self) {
            throw PermissionDoesNotExistException::named($name, (string) $guardName);
        }

        return $permission;
    }

    public static function findOrCreate(
        string $name,
        ?string $guardName = null,
        ?string $group = null,
        ?string $description = null,
    ): self {
        $guardName ??= config('auth.defaults.guard', 'web');

        $permission = static::query()
            ->where('name', $name)
            ->where('guard_name', $guardName)
            ->first();

        if ($permission instanceof self) {
            return $permission;
        }

        /** @var self */
        return static::query()->create([
            'name' => $name,
            'guard_name' => $guardName,
            'group' => $group,
            'description' => $description,
        ]);
    }
}
