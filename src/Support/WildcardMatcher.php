<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Support;

class WildcardMatcher
{
    public static function matches(string $pattern, string $permission): bool
    {
        if ($pattern === $permission) {
            return true;
        }

        if ($pattern === '*') {
            return true;
        }

        if (! str_contains($pattern, '*')) {
            return false;
        }

        $quoted = preg_quote($pattern, '/');
        $regex = '/^'.str_replace('\*', '.*', $quoted).'$/';

        return (bool) preg_match($regex, $permission);
    }

    /**
     * @param  array<int, string>  $patterns
     */
    public static function matchesAny(string $permission, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (self::matches($pattern, $permission)) {
                return true;
            }
        }

        return false;
    }
}
