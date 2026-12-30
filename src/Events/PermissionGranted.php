<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Events;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RaviMakes\RbacPro\Contracts\PermissionContract;

class PermissionGranted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Model $model,
        public readonly PermissionContract $permission,
        public readonly Model|int|string|null $scope = null,
        public readonly ?DateTimeInterface $expiresAt = null,
    ) {}
}
