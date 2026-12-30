<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'rbac:install {--force : Overwrite existing configuration and migration files}';

    protected $description = 'Install laravel-rbac-pro configuration and database migrations';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $this->call('vendor:publish', [
            '--tag' => 'rbac-pro-config',
            '--force' => $force,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'rbac-pro-migrations',
            '--force' => $force,
        ]);

        $this->info('laravel-rbac-pro installed successfully. Run `php artisan migrate` to create the RBAC tables.');

        return self::SUCCESS;
    }
}
