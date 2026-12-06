# HerbGuard project instructions

- Treat this repository as a Laravel 12 application. Follow existing patterns in `routes/`, `app/`, `database/`, `resources/`, and `tests/`; make focused changes and preserve existing behavior unless the task requires a change.
- MySQL is the application's database. Tests use in-memory SQLite as configured in `phpunit.xml`; do not change the application's database choice just to run tests.
- Keep authorization and ownership checks intact. User-owned records must remain scoped to the signed-in user, and admin routes must retain admin middleware.
- Read external credentials through Laravel configuration, never directly from `env()` in application code. Do not commit `.env` values or other secrets.
- Use `database/data/herbal_plants_dataset.csv` and `PlantDatasetTransferService` for plant data. `database/data/admin.csv` is public demo data only and must not be used in production.
- Keep scan images private, preserve upload throttling and cleanup, and do not present plant identification or herbal guidance as medical advice.
- Check the target Blade page's current asset conventions before changing frontend code; pages may use public assets or Vite inputs.
- Validate PHP changes with focused tests or `php artisan test`; run Pint on changed PHP files. Run `npm run build` for frontend or dependency changes.
