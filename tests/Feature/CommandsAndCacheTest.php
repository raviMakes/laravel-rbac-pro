<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Tests\Feature;

use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;
use RaviMakes\RbacPro\Tests\Fixtures\User;
use RaviMakes\RbacPro\Tests\TestCase;

class CommandsAndCacheTest extends TestCase
{
    public function test_artisan_commands_create_assign_inspect_and_reset_cache(): void
    {
        $this->artisan('rbac:create-permission', [
            'name' => 'reports.view',
            '--group' => 'reports',
        ])->assertSuccessful();

        $this->artisan('rbac:create-role', [
            'name' => 'analyst',
            '--permissions' => 'reports.view',
        ])->assertSuccessful();

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);

        $this->artisan('rbac:assign-role', [
            'role' => 'analyst',
            'userId' => $user->getKey(),
        ])->assertSuccessful();

        $this->assertTrue($user->fresh()->hasPermissionTo('reports.view'));

        $this->artisan('rbac:inspect', [
            'userId' => $user->getKey(),
        ])->expectsOutputToContain('reports.view')->assertSuccessful();

        $this->artisan('rbac:cache-reset')->assertSuccessful();
    }

    public function test_cache_invalidates_automatically_when_role_permissions_change(): void
    {
        Permission::findOrCreate('posts.view');
        Permission::findOrCreate('posts.create');

        $role = Role::findOrCreate('author')->givePermissionTo('posts.view');
        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->assignRole($role);

        // Warm cache
        $this->assertTrue($user->hasPermissionTo('posts.view'));
        $this->assertFalse($user->hasPermissionTo('posts.create'));

        // Mutate role permissions -> should invalidate cache automatically
        $role->givePermissionTo('posts.create');

        $this->assertTrue($user->hasPermissionTo('posts.create'));
    }
}
