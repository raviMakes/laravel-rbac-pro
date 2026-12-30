# Laravel RBAC Pro

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%20%7C%2011.x%20%7C%2012.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg?style=flat-square)](LICENSE)

**`laravel-rbac-pro`** is an enterprise-grade Role-Based Access Control (RBAC) package for Laravel applications. Built with strict typing (`PHP 8.2+`), clean contracts, and zero-boilerplate Laravel integration, it goes beyond basic role/permission mapping with **hierarchical role inheritance**, **multi-tenant scoping**, **explicit deny overrides**, **time-bounded access**, and **wildcard matching**.

---

## Features

- **Hierarchical Role Inheritance (DAG):** Roles can inherit permissions from parent roles (`$editor->inheritFrom($viewer)`), with automatic cycle detection (`CircularRoleHierarchyException`).
- **Multi-Tenant / Scoped RBAC:** Assign roles and permissions scoped to any Eloquent model (e.g., `Team`, `Organization`) or scalar ID, while seamlessly supporting global assignments.
- **Explicit Deny Overrides:** `forbidPermissionTo()` overrides any role-inherited, direct, or super-admin grant.
- **Expiring Assignments:** Grant temporary elevated access with `expiresAt` on any role or permission.
- **Wildcard Permissions:** Supports dot-notation patterns (`posts.*`, `*.view`, `*`).
- **Driver-Agnostic Versioned Caching:** High-performance permission resolution with automatic cache invalidation across all Laravel cache drivers (`array`, `file`, `redis`, `database`).
- **Seamless Laravel Integration:** `Gate::before` authorization, route middleware (`rbac.role`, `rbac.permission`, `rbac.role_or_permission`), Blade directives (`@role`, `@hasanyrole`, `@permission`), and domain events for audit logging.
- **Artisan CLI Tooling:** Create roles/permissions, assign roles, reset cache, and inspect effective permissions right from your terminal (`rbac:inspect`).

---

## Installation

```bash
composer require ravimakes/laravel-rbac-pro
```

Publish the configuration and migration files, then run migrations:

```bash
php artisan rbac:install
php artisan migrate
```

Add the `HasRolesAndPermissions` trait to your `User` model:

```php
use Illuminate\Foundation\Auth\User as Authenticatable;
use RaviMakes\RbacPro\Traits\HasRolesAndPermissions;

class User extends Authenticatable
{
    use HasRolesAndPermissions;
}
```

---

## Usage

### 1. Roles, Permissions & Inheritance

```php
use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;

Permission::findOrCreate('posts.view');
Permission::findOrCreate('posts.edit');
Permission::findOrCreate('posts.publish');

$viewer = Role::findOrCreate('viewer')->givePermissionTo('posts.view');
$editor = Role::findOrCreate('editor')->givePermissionTo('posts.edit')->inheritFrom($viewer);
$publisher = Role::findOrCreate('publisher')->givePermissionTo('posts.publish')->inheritFrom($editor);

$user->assignRole('publisher');

$user->hasPermissionTo('posts.view'); // true (inherited through editor -> viewer)
$user->can('posts.edit');             // true (via Laravel Gate integration)
```

### 2. Multi-Tenant / Scoped Assignments

```php
$user->assignRole('admin', $teamA);
$user->assignRole('viewer', $teamB);

$user->hasRole('admin', $teamA);                // true
$user->hasRole('admin', $teamB);                // false
$user->hasPermissionTo('billing.manage', $teamA); // true
$user->hasPermissionTo('billing.manage', $teamB); // false
```

### 3. Explicit Denies & Expiring Access

```php
// Explicit deny overrides even super-admin or role permissions
$user->forbidPermissionTo('posts.delete');
$user->hasPermissionTo('posts.delete'); // false

// Temporary elevated access
$user->assignRole('support-agent', expiresAt: now()->addHours(4));
```

### 4. Wildcard Permissions

```php
$user->givePermissionTo('posts.*');

$user->hasPermissionTo('posts.create'); // true
$user->hasPermissionTo('posts.delete'); // true
```

### 5. Route Middleware & Blade Directives

```php
Route::middleware(['auth', 'rbac.role:admin|editor'])->group(function () {
    Route::post('/posts', [PostController::class, 'store'])
        ->middleware('rbac.permission:posts.create');
});
```

```blade
@role('editor')
    <a href="/posts/create">New Post</a>
@endrole

@permission('billing.manage', $team)
    <a href="/billing">Manage Billing</a>
@endpermission
```

---

## Artisan CLI

```bash
php artisan rbac:install
php artisan rbac:create-permission posts.edit --group=posts
php artisan rbac:create-role editor --permissions=posts.edit --parent=viewer
php artisan rbac:assign-role editor 1 --expires="+7 days"
php artisan rbac:inspect 1
php artisan rbac:cache-reset
```

---

## Testing & Quality

```bash
composer test         # Run PHPUnit / Orchestra Testbench suite
composer analyse      # Run PHPStan (Larastan) static analysis
composer format-test  # Check PSR-12 / Laravel Pint code style
```

---

## License

`laravel-rbac-pro` is open-sourced software licensed under the [MIT license](LICENSE).  
Built by [@raviMakes](https://github.com/raviMakes).
