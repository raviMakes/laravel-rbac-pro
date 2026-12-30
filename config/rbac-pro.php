<?php

declare(strict_types=1);
use RaviMakes\RbacPro\Models\Permission;
use RaviMakes\RbacPro\Models\Role;

return [
    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | Customize the Eloquent models used by laravel-rbac-pro. Your custom models
    | must implement the corresponding contracts.
    |
    */
    'models' => [
        'role' => Role::class,
        'permission' => Permission::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Tables
    |--------------------------------------------------------------------------
    |
    | Table names used by the package migrations and Eloquent relationships.
    |
    */
    'table_names' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        'role_has_permissions' => 'role_has_permissions',
        'role_hierarchy' => 'role_hierarchy',
        'model_has_roles' => 'model_has_roles',
        'model_has_permissions' => 'model_has_permissions',
    ],

    /*
    |--------------------------------------------------------------------------
    | Column Names
    |--------------------------------------------------------------------------
    */
    'column_names' => [
        'model_morph_key' => 'model_id',
        'scope_morph_key' => 'scope_id',
    ],

    /*
    |--------------------------------------------------------------------------
    | Wildcard Permissions
    |--------------------------------------------------------------------------
    |
    | Enable dot-notation wildcard matching (e.g., "posts.*", "*.view", "*").
    |
    */
    'enable_wildcard_permission' => true,

    /*
    |--------------------------------------------------------------------------
    | Super-Admin Bypass
    |--------------------------------------------------------------------------
    |
    | When enabled, users holding the configured super-admin role bypass all
    | Gate authorization checks unless explicitly denied.
    |
    */
    'super_admin' => [
        'enabled' => true,
        'role' => 'super-admin',
    ],

    /*
    |--------------------------------------------------------------------------
    | Gate Integration
    |--------------------------------------------------------------------------
    |
    | Automatically register a Gate::before callback so Laravel's native
    | $user->can(...) and @can(...) work seamlessly with RBAC Pro.
    |
    */
    'register_gate_before' => true,

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    |
    | Effective permissions per user and scope are cached to minimize database
    | queries. Cache entries are automatically invalidated on role/permission
    | mutations.
    |
    */
    'cache' => [
        'expiration_time' => 86400, // 24 hours in seconds
        'key_prefix' => 'rbac_pro.',
        'store' => 'default',
    ],

    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    |
    | Dispatch domain events when roles or permissions are assigned, revoked,
    | or denied for audit logging.
    |
    */
    'events_enabled' => true,
];
