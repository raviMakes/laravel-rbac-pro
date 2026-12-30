<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Tests\Feature;

use Illuminate\Support\Facades\Event;
use RaviMakes\RbacPro\Events\PermissionDenied;
use RaviMakes\RbacPro\Events\RoleAssigned;
use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;
use RaviMakes\RbacPro\Tests\Fixtures\User;
use RaviMakes\RbacPro\Tests\TestCase;

class ExplicitDenyAndExpiryTest extends TestCase
{
    public function test_explicit_deny_overrides_role_and_super_admin(): void
    {
        Event::fake();

        Permission::findOrCreate('posts.delete');
        Permission::findOrCreate('posts.edit');

        $superAdmin = Role::findOrCreate('super-admin');
        $editor = Role::findOrCreate('editor')->givePermissionTo('posts.delete', 'posts.edit');

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->assignRole($superAdmin);
        $user->assignRole($editor);
        $user->forbidPermissionTo('posts.delete');

        Event::assertDispatched(RoleAssigned::class);
        Event::assertDispatched(PermissionDenied::class);

        $this->assertFalse($user->hasPermissionTo('posts.delete'));
        $this->assertTrue($user->hasPermissionTo('posts.edit'));

        $user->unforbidPermissionTo('posts.delete');
        $this->assertTrue($user->hasPermissionTo('posts.delete'));
    }

    public function test_expired_role_and_permission_assignments_are_ignored(): void
    {
        Permission::findOrCreate('deploy.production');
        Role::findOrCreate('deployer')->givePermissionTo('deploy.production');

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->assignRole('deployer', expiresAt: now()->subMinute());

        $this->assertFalse($user->hasRole('deployer'));
        $this->assertFalse($user->hasPermissionTo('deploy.production'));

        $user->assignRole('deployer', expiresAt: now()->addHour());

        $this->assertTrue($user->hasRole('deployer'));
        $this->assertTrue($user->hasPermissionTo('deploy.production'));
    }

    public function test_wildcard_permission_assignment(): void
    {
        Permission::findOrCreate('posts.*');

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->givePermissionTo('posts.*');

        $this->assertTrue($user->hasPermissionTo('posts.create'));
        $this->assertTrue($user->hasPermissionTo('posts.update'));
        $this->assertFalse($user->hasPermissionTo('users.delete'));
    }
}
