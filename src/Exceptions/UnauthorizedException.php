<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class UnauthorizedException extends HttpException
{
    /**
     * @param  array<int, string>  $requiredRoles
     */
    public static function forRoles(array $requiredRoles): self
    {
        $roles = implode(', ', $requiredRoles);

        return new self(403, "User does not have the right roles. Required: [{$roles}].");
    }

    /**
     * @param  array<int, string>  $requiredPermissions
     */
    public static function forPermissions(array $requiredPermissions): self
    {
        $permissions = implode(', ', $requiredPermissions);

        return new self(403, "User does not have the right permissions. Required: [{$permissions}].");
    }

    /**
     * @param  array<int, string>  $requiredItems
     */
    public static function forRolesOrPermissions(array $requiredItems): self
    {
        $items = implode(', ', $requiredItems);

        return new self(403, "User does not have any of the necessary access rights. Required: [{$items}].");
    }

    public static function notLoggedIn(): self
    {
        return new self(403, 'User is not logged in.');
    }
}
