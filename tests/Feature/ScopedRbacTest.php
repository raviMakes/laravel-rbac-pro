<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Tests\Feature;

use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;
use RaviMakes\RbacPro\Tests\Fixtures\Team;
use RaviMakes\RbacPro\Tests\Fixtures\User;
use RaviMakes\RbacPro\Tests\TestCase;

class ScopedRbacTest extends TestCase
{
    public function test_user_can_have_different_roles_per_team_scope(): void
    {
        Permission::findOrCreate('billing.manage');
        Permission::findOrCreate('posts.view');

        $admin = Role::findOrCreate('admin')->givePermissionTo('billing.manage', 'posts.view');
        $viewer = Role::findOrCreate('viewer')->givePermissionTo('posts.view');

        $teamA = Team::query()->create(['name' => 'Alpha']);
        $teamB = Team::query()->create(['name' => 'Beta']);

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->assignRole($admin, $teamA);
        $user->assignRole($viewer, $teamB);

        $this->assertTrue($user->hasRole('admin', $teamA));
        $this->assertFalse($user->hasRole('admin', $teamB));
        $this->assertTrue($user->hasRole('viewer', $teamB));

        $this->assertTrue($user->hasPermissionTo('billing.manage', $teamA));
        $this->assertFalse($user->hasPermissionTo('billing.manage', $teamB));
        $this->assertTrue($user->hasPermissionTo('posts.view', $teamB));
        $this->assertFalse($user->hasPermissionTo('billing.manage'));
    }

    public function test_global_role_applies_across_all_scopes(): void
    {
        Permission::findOrCreate('audit.read');
        Role::findOrCreate('auditor')->givePermissionTo('audit.read');

        $team = Team::query()->create(['name' => 'Gamma']);
        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->assignRole('auditor');

        $this->assertTrue($user->hasPermissionTo('audit.read'));
        $this->assertTrue($user->hasPermissionTo('audit.read', $team));
    }
}
