<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Exceptions;

use InvalidArgumentException;

class PermissionDoesNotExistException extends InvalidArgumentException
{
    public static function named(string $name, string $guardName): self
    {
        return new self("There is no permission named `{$name}` for guard `{$guardName}`.");
    }
}
