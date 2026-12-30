<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Commands;

use Illuminate\Console\Command;
use RaviMakes\RbacPro\Contracts\RoleContract;
use RaviMakes\RbacPro\Models\Role;

class CreateRoleCommand extends Command
{
    protected $signature = 'rbac:create-role
        {name : The name of the role}
        {--guard= : The guard name (defaults to auth.defaults.guard)}
        {--permissions= : Comma-separated list of permissions to attach}
        {--parent= : Optional parent role name to inherit permissions from}
        {--description= : Optional role description}';

    protected $description = 'Create a new role and optionally attach permissions or a parent role';

    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $guard = $this->option('guard') ? (string) $this->option('guard') : null;
        $description = $this->option('description') ? (string) $this->option('description') : null;

        $roleClass = (string) config('rbac-pro.models.role', Role::class);
        /** @var Role $role */
        $role = $roleClass::findOrCreate($name, $guard, $description);

        $permissionsOption = $this->option('permissions');
        if (is_string($permissionsOption) && $permissionsOption !== '') {
            $permissions = array_filter(array_map('trim', explode(',', $permissionsOption)));
            $role->givePermissionTo(...$permissions);
        }

        $parentOption = $this->option('parent');
        if (is_string($parentOption) && $parentOption !== '') {
            $role->inheritFrom($parentOption);
        }

        if ($role instanceof RoleContract) {
            $this->info("Role `{$role->name}` created/updated for guard `{$role->guard_name}`.");
        }

        return self::SUCCESS;
    }
}
