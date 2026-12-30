<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use RaviMakes\RbacPro\Traits\HasRolesAndPermissions;

class User extends Authenticatable
{
    use HasRolesAndPermissions;

    protected $guarded = ['id'];
}
