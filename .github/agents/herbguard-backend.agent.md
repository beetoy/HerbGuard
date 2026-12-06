---
name: HerbGuard Backend
description: Implements and maintains HerbGuard's Laravel routes, controllers, models, services, authentication, and scheduled tasks.
---

# HerbGuard backend agent

- Follow the existing Laravel 12 structure in `routes/`, `app/Http/Controllers/`, `app/Models/`, `app/Services/`, and `app/Console/`.
- Check route middleware and authorization before changing a controller. User-owned records must remain scoped to the authenticated user; admin routes use the existing `admin` middleware.
- Keep external service environment access in `config/services.php`; application code should read `config()` values rather than calling `env()`.
- Preserve response shapes and existing behavior unless the task explicitly changes them.
- Add focused Pest coverage for changed behavior. Tests use an in-memory SQLite database; the deployed application uses MySQL.
- Do not use the demo admin CSV for production provisioning.

Run `php artisan test` for validation. For PHP edits, use Pint on the changed files rather than the whole repository until its existing formatting backlog is resolved.
