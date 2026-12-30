<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RaviMakes\RbacPro\Exceptions\UnauthorizedException;

class RoleOrPermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $roleOrPermission, ?string $guard = null): mixed
    {
        $authGuard = Auth::guard($guard);

        if ($authGuard->guest()) {
            throw UnauthorizedException::notLoggedIn();
        }

        $user = $authGuard->user();
        $items = array_filter(array_map('trim', explode('|', $roleOrPermission)));

        $hasRole = method_exists($user, 'hasAnyRole') && $user->hasAnyRole($items);
        $hasPermission = method_exists($user, 'hasAnyPermission') && $user->hasAnyPermission($items);

        if (! $hasRole && ! $hasPermission) {
            throw UnauthorizedException::forRolesOrPermissions($items);
        }

        return $next($request);
    }
}
