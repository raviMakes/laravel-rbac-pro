# Changelog

All notable changes to `laravel-rbac-pro` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-30

### Added
- Core `Role` and `Permission` Eloquent models with configurable table names and model contracts.
- Hierarchical role inheritance (`inheritFrom`) with BFS-based cycle detection (`CircularRoleHierarchyException`).
- Multi-tenant / scoped RBAC supporting any Eloquent model or scalar scope ID alongside global roles.
- Explicit deny overrides (`forbidPermissionTo`, `unforbidPermissionTo`) that take precedence over role and super-admin grants.
- Time-bounded role and permission assignments (`expiresAt`).
- Dot-notation wildcard permission matching (`posts.*`, `*.view`, `*`).
- Driver-agnostic versioned caching (`PermissionCache`) with automatic invalidation on model/assignment mutations.
- Laravel `Gate::before` integration, route middleware (`rbac.role`, `rbac.permission`, `rbac.role_or_permission`), and Blade directives (`@role`, `@hasanyrole`, `@permission`).
- Domain events (`RoleAssigned`, `RoleRevoked`, `PermissionGranted`, `PermissionDenied`) for audit trails.
- Artisan CLI suite: `rbac:install`, `rbac:create-role`, `rbac:create-permission`, `rbac:assign-role`, `rbac:inspect`, `rbac:cache-reset`.
