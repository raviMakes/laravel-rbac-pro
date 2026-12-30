<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RaviMakes\RbacPro\Contracts\RoleContract;

class RoleRevoked
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Model $model,
        public readonly RoleContract $role,
        public readonly Model|int|string|null $scope = null,
    ) {}
}
