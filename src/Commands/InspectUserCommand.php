<?php

declare(strict_types=1);

namespace RaviMakes\RbacPro\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class InspectUserCommand extends Command
{
    protected $signature = 'rbac:inspect
        {userId : The user primary key}
        {--model= : The user model class (defaults to auth.providers.users.model)}
        {--scope= : Optional scalar scope ID}';

    protected $description = 'Inspect active roles, effective permissions, and explicit denies for a user';

    public function handle(): int
    {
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

        if (! method_exists($user, 'getEffectivePermissions')) {
            $this->error("Model `{$modelClass}` must use the HasRolesAndPermissions trait.");

            return self::FAILURE;
        }

        $scope = $this->option('scope') ? (string) $this->option('scope') : null;
        /** @var array<int, string> $roles */
        $roles = method_exists($user, 'getRoleNames') ? $user->getRoleNames($scope) : [];
        /** @var array<int, string> $effective */
        $effective = $user->getEffectivePermissions($scope);
        /** @var array<int, string> $forbidden */
        $forbidden = method_exists($user, 'getForbiddenPermissions') ? $user->getForbiddenPermissions($scope) : [];

        $this->info("RBAC Inspection for {$modelClass}#{$userId} (scope: ".($scope ?? 'global').')');

        $this->table(['Category', 'Values'], [
            ['Active Roles', $roles !== [] ? implode(', ', $roles) : '(none)'],
            ['Effective Permissions', $effective !== [] ? implode(', ', $effective) : '(none)'],
            ['Explicit Denies', $forbidden !== [] ? implode(', ', $forbidden) : '(none)'],
        ]);

        return self::SUCCESS;
    }
}
