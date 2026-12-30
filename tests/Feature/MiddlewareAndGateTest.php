<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;
use RaviMakes\RbacPro\Tests\Fixtures\User;
use RaviMakes\RbacPro\Tests\TestCase;

class MiddlewareAndGateTest extends TestCase
{
    public function test_laravel_gate_integrates_with_rbac_pro(): void
    {
        Permission::findOrCreate('invoices.export');
        Role::findOrCreate('accountant')->givePermissionTo('invoices.export');

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->assignRole('accountant');

        $this->assertTrue(Gate::forUser($user)->allows('invoices.export'));
        $this->assertFalse(Gate::forUser($user)->allows('invoices.delete'));
    }

    public function test_route_middleware_protects_endpoints(): void
    {
        Permission::findOrCreate('posts.edit');
        Role::findOrCreate('editor')->givePermissionTo('posts.edit');

        Route::middleware('rbac.role:editor')->get('/test-role', fn () => 'ok');
        Route::middleware('rbac.permission:posts.edit')->get('/test-perm', fn () => 'ok');
        Route::middleware('rbac.role_or_permission:admin|posts.edit')->get('/test-either', fn () => 'ok');

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);

        $this->actingAs($user)->get('/test-role')->assertStatus(403);
        $this->actingAs($user)->get('/test-perm')->assertStatus(403);
        $this->actingAs($user)->get('/test-either')->assertStatus(403);

        $user->assignRole('editor');

        $this->actingAs($user)->get('/test-role')->assertStatus(200);
        $this->actingAs($user)->get('/test-perm')->assertStatus(200);
        $this->actingAs($user)->get('/test-either')->assertStatus(200);
    }

    public function test_blade_directives_render_conditionally(): void
    {
        Permission::findOrCreate('posts.edit');
        Role::findOrCreate('editor')->givePermissionTo('posts.edit');

        $user = User::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com']);
        $user->assignRole('editor');

        $this->actingAs($user);

        $output = Blade::render('@role("editor") is-editor @endrole @permission("posts.edit") can-edit @endpermission @role("admin") is-admin @endrole');

        $this->assertStringContainsString('is-editor', $output);
        $this->assertStringContainsString('can-edit', $output);
        $this->assertStringNotContainsString('is-admin', $output);
    }
}
