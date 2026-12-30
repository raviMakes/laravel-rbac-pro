<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Support;

use Closure;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Model;

class PermissionCache
{
    public function __construct(
        private readonly CacheManager $cacheManager,
    ) {}

    public function store(): Repository
    {
        $store = config('rbac-pro.cache.store', 'default');

        return $store === 'default'
            ? $this->cacheManager->store()
            : $this->cacheManager->store((string) $store);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function rememberForUser(
        Model $model,
        string $bucket,
        Model|int|string|null $scope,
        string $guardName,
        Closure $callback,
    ): mixed {
        $key = $this->buildUserKey($model, $bucket, $scope, $guardName);
        $ttl = (int) config('rbac-pro.cache.expiration_time', 86400);

        return $this->store()->remember($key, $ttl, $callback);
    }

    public function forgetUser(Model $model): void
    {
        $userVersionKey = $this->userVersionKey($model);
        $current = (int) $this->store()->get($userVersionKey, 1);
        $this->store()->forever($userVersionKey, $current + 1);
    }

    public function forgetAll(): void
    {
        $globalKey = $this->prefix().'global_version';
        $current = (int) $this->store()->get($globalKey, 1);
        $this->store()->forever($globalKey, $current + 1);
    }

    private function buildUserKey(
        Model $model,
        string $bucket,
        Model|int|string|null $scope,
        string $guardName,
    ): string {
        $globalVersion = (int) $this->store()->get($this->prefix().'global_version', 1);
        $userVersion = (int) $this->store()->get($this->userVersionKey($model), 1);
        $scopeKey = ScopeResolver::cacheKey($scope);
        $morph = str_replace('\\', '_', $model->getMorphClass());

        return sprintf(
            '%sv%d.uv%d.%s.%s.%s.%s.%s',
            $this->prefix(),
            $globalVersion,
            $userVersion,
            $morph,
            (string) $model->getKey(),
            $guardName,
            $scopeKey,
            $bucket
        );
    }

    private function userVersionKey(Model $model): string
    {
        $morph = str_replace('\\', '_', $model->getMorphClass());

        return $this->prefix()."user_version.{$morph}.{$model->getKey()}";
    }

    private function prefix(): string
    {
        return (string) config('rbac-pro.cache.key_prefix', 'rbac_pro.');
    }
}
