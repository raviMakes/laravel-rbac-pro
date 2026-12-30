<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Commands;

use Illuminate\Console\Command;
use RaviMakes\RbacPro\Models\Permission;

class CreatePermissionCommand extends Command
{
    protected $signature = 'rbac:create-permission
        {name : The name of the permission}
        {--guard= : The guard name (defaults to auth.defaults.guard)}
        {--group= : Optional permission group (e.g., posts, billing)}
        {--description= : Optional permission description}';

    protected $description = 'Create a new permission';

    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $guard = $this->option('guard') ? (string) $this->option('guard') : null;
        $group = $this->option('group') ? (string) $this->option('group') : null;
        $description = $this->option('description') ? (string) $this->option('description') : null;

        $permissionClass = (string) config('rbac-pro.models.permission', Permission::class);
        /** @var Permission $permission */
        $permission = $permissionClass::findOrCreate($name, $guard, $group, $description);

        $this->info("Permission `{$permission->name}` created/verified for guard `{$permission->guard_name}`.");

        return self::SUCCESS;
    }
}
