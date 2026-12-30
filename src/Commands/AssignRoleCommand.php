<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class AssignRoleCommand extends Command
{
    protected $signature = 'rbac:assign-role
        {role : The role name}
        {userId : The user primary key}
        {--model= : The user model class (defaults to auth.providers.users.model)}
        {--scope= : Optional scalar scope ID}
        {--expires= : Optional expiration datetime (e.g. "+7 days" or "2027-01-01 00:00:00")}';

    protected $description = 'Assign a role to a user model';

    public function handle(): int
    {
        $role = (string) $this->argument('role');
        $userId = $this->argument('userId');
        $modelClass = $this->option('model')
            ? (string) $this->option('model')
            : (string) config('auth.providers.users.model', 'App\\Models\\User');

        if (! class_exists($modelClass)) {
            $this->error("Model class `{$modelClass}` does not exist.");

            return self::FAILURE;
        }

        /** @var Model|null $user */
        $user = $modelClass::query()->find($userId);

        if ($user === null) {
            $this->error("User with ID `{$userId}` not found.");

            return self::FAILURE;
        }

        if (! method_exists($user, 'assignRole')) {
            $this->error("Model `{$modelClass}` must use the HasRolesAndPermissions trait.");

            return self::FAILURE;
        }

        $scope = $this->option('scope') ? (string) $this->option('scope') : null;
        $expiresOption = $this->option('expires');
        $expiresAt = is_string($expiresOption) && $expiresOption !== ''
            ? Carbon::parse($expiresOption)
            : null;

        $user->assignRole($role, $scope, $expiresAt);

        $this->info("Assigned role `{$role}` to {$modelClass}#{$userId}.");

        return self::SUCCESS;
    }
}
