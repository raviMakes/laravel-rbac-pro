<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Exceptions;

use InvalidArgumentException;

class CircularRoleHierarchyException extends InvalidArgumentException
{
    public static function detected(string $parentRole, string $childRole): self
    {
        return new self(
            "Circular role hierarchy detected: assigning '{$parentRole}' as parent of '{$childRole}' would create a cycle."
        );
    }
}
