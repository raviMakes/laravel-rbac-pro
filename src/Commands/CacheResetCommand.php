<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Commands;

use Illuminate\Console\Command;
use RaviMakes\RbacPro\Contracts\RbacRegistrarContract;

class CacheResetCommand extends Command
{
    protected $signature = 'rbac:cache-reset';

    protected $description = 'Reset the laravel-rbac-pro permission cache';

    public function handle(RbacRegistrarContract $registrar): int
    {
        $registrar->forgetCachedPermissions();

        $this->info('Permission cache flushed.');

        return self::SUCCESS;
    }
}
