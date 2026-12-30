<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RaviMakes\RbacPro\Exceptions\UnauthorizedException;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role, ?string $guard = null): mixed
    {
        $authGuard = Auth::guard($guard);

        if ($authGuard->guest()) {
            throw UnauthorizedException::notLoggedIn();
        }

        $user = $authGuard->user();
        $roles = array_filter(array_map('trim', explode('|', $role)));

        if (! method_exists($user, 'hasAnyRole') || ! $user->hasAnyRole($roles)) {
            throw UnauthorizedException::forRoles($roles);
        }

        return $next($request);
    }
}
