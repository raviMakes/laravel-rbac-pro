<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Support;

use Illuminate\Database\Eloquent\Model;

class ScopeResolver
{
    /**
     * @return array{0: ?string, 1: ?string}
     */
    public static function resolve(Model|int|string|null $scope): array
    {
        if ($scope === null) {
            return [null, null];
        }

        if ($scope instanceof Model) {
            return [$scope->getMorphClass(), (string) $scope->getKey()];
        }

        return ['__scalar__', (string) $scope];
    }

    public static function cacheKey(Model|int|string|null $scope): string
    {
        [$type, $id] = self::resolve($scope);

        if ($type === null || $id === null) {
            return 'global';
        }

        return "{$type}:{$id}";
    }
}
