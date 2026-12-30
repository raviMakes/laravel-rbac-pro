<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Exceptions;

use InvalidArgumentException;

class RoleDoesNotExistException extends InvalidArgumentException
{
    public static function named(string $name, string $guardName): self
    {
        return new self("There is no role named `{$name}` for guard `{$guardName}`.");
    }
}
