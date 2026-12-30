<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use RaviMakes\RbacPro\Commands\AssignRoleCommand;
use RaviMakes\RbacPro\Commands\CacheResetCommand;
use RaviMakes\RbacPro\Commands\CreatePermissionCommand;
use RaviMakes\RbacPro\Commands\CreateRoleCommand;
use RaviMakes\RbacPro\Commands\InspectUserCommand;
use RaviMakes\RbacPro\Commands\InstallCommand;
use RaviMakes\RbacPro\Contracts\PermissionContract;
use RaviMakes\RbacPro\Contracts\RbacRegistrarContract;
use RaviMakes\RbacPro\Contracts\RoleContract;
use RaviMakes\RbacPro\Middleware\PermissionMiddleware;
use RaviMakes\RbacPro\Middleware\RoleMiddleware;
use RaviMakes\RbacPro\Middleware\RoleOrPermissionMiddleware;
use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;
use RaviMakes\RbacPro\Support\PermissionCache;

class RbacProServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/rbac-pro.php', 'rbac-pro');

        $this->app->singleton(PermissionCache::class);
        $this->app->singleton(RbacRegistrar::class);
        $this->app->alias(RbacRegistrar::class, RbacRegistrarContract::class);

        $this->app->bind(RoleContract::class, function ($app) {
            return $app->make((string) config('rbac-pro.models.role', Role::class));
        });

        $this->app->bind(PermissionContract::class, function ($app) {
            return $app->make((string) config('rbac-pro.models.permission', Permission::class));
        });
    }

    public function boot(Gate $gate, Router $router): void
    {
        $this->registerPublishing();
        $this->registerCommands();
        $this->registerMiddleware($router);
        $this->registerGate($gate);
        $this->registerBladeDirectives();
    }

    private function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/rbac-pro.php' => config_path('rbac-pro.php'),
        ], 'rbac-pro-config');

        $timestamp = date('Y_m_d_His');
        $this->publishes([
            __DIR__.'/../database/migrations/create_rbac_pro_tables.php.stub' => database_path("migrations/{$timestamp}_create_rbac_pro_tables.php"),
        ], 'rbac-pro-migrations');
    }

    private function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            InstallCommand::class,
            CreateRoleCommand::class,
            CreatePermissionCommand::class,
            AssignRoleCommand::class,
            InspectUserCommand::class,
            CacheResetCommand::class,
        ]);
    }

    private function registerMiddleware(Router $router): void
    {
        $router->aliasMiddleware('rbac.role', RoleMiddleware::class);
        $router->aliasMiddleware('rbac.permission', PermissionMiddleware::class);
        $router->aliasMiddleware('rbac.role_or_permission', RoleOrPermissionMiddleware::class);
    }

    private function registerGate(Gate $gate): void
    {
        if (! (bool) config('rbac-pro.register_gate_before', true)) {
            return;
        }

        $gate->before(function ($user, string $ability): ?bool {
            if (! is_object($user) || ! method_exists($user, 'hasPermissionTo')) {
                return null;
            }

            if ($user->hasPermissionTo($ability)) {
                return true;
            }

            return null;
        });
    }

    private function registerBladeDirectives(): void
    {
        $this->callAfterResolving('blade.compiler', function (BladeCompiler $blade): void {
            $blade->if('role', function (string|array $roles, mixed $scope = null): bool {
                $user = auth()->user();

                return $user !== null && method_exists($user, 'hasRole') && $user->hasRole($roles, $scope);
            });

            $blade->if('hasanyrole', function (array $roles, mixed $scope = null): bool {
                $user = auth()->user();

                return $user !== null && method_exists($user, 'hasAnyRole') && $user->hasAnyRole($roles, $scope);
            });

            $blade->if('permission', function (string $permission, mixed $scope = null): bool {
                $user = auth()->user();

                return $user !== null && method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo($permission, $scope);
            });
        });
    }
}
