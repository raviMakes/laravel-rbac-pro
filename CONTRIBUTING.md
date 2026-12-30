# Contributing

Thank you for considering contributing to `laravel-rbac-pro`!

## Local Development Setup

1. Clone the repository:
   ```bash
   git clone https://github.com/raviMakes/laravel-rbac-pro.git
   cd laravel-rbac-pro
   ```
2. Install dependencies:
   ```bash
   composer install
   ```
3. Run the test suite, static analysis, and code style checks:
   ```bash
   composer test
   composer analyse
   composer format-test
   ```

## Guidelines

- Follow PSR-12 / Laravel Pint formatting (`declare(strict_types=1);` in all PHP files).
- Ensure PHPStan passes with zero errors (`composer analyse`).
- Add unit and/or feature tests for any new features or bug fixes.
