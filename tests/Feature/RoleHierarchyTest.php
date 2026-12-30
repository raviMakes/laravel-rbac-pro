<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Tests\Feature;

use RaviMakes\RbacPro\Exceptions\CircularRoleHierarchyException;
use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;
use RaviMakes\RbacPro\Tests\Fixtures\User;
use RaviMakes\RbacPro\Tests\TestCase;

class RoleHierarchyTest extends TestCase
{
    public function test_role_inherits_permissions_from_parent_chain(): void
    {
        Permission::findOrCreate('posts.view');
        Permission::findOrCreate('posts.edit');
        Permission::findOrCreate('posts.publish');

        $viewer = Role::findOrCreate('viewer');
        $viewer->givePermissionTo('posts.view');

        $editor = Role::findOrCreate('editor');
        $editor->givePermissionTo('posts.edit');
        $editor->inheritFrom($viewer);

        $publisher = Role::findOrCreate('publisher');
        $publisher->givePermissionTo('posts.publish');
        $publisher->inheritFrom($editor);

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->assignRole('publisher');

        $this->assertTrue($user->hasPermissionTo('posts.publish'));
        $this->assertTrue($user->hasPermissionTo('posts.edit'));
        $this->assertTrue($user->hasPermissionTo('posts.view'));
    }

    public function test_circular_role_hierarchy_throws_exception(): void
    {
        $roleA = Role::findOrCreate('role-a');
        $roleB = Role::findOrCreate('role-b');
        $roleC = Role::findOrCreate('role-c');

        $roleB->inheritFrom($roleA);
        $roleC->inheritFrom($roleB);

        $this->expectException(CircularRoleHierarchyException::class);

        $roleA->inheritFrom($roleC);
    }

    public function test_self_inheritance_throws_exception(): void
    {
        $role = Role::findOrCreate('admin');

        $this->expectException(CircularRoleHierarchyException::class);

        $role->inheritFrom($role);
    }
}
