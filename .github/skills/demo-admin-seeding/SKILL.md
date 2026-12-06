---
name: demo-admin-seeding
description: Use when changing the local/demo admin account, its CSV seed data, or admin seeding behavior.
---

# Demo admin seeding

- The single local/demo account is defined in `database/data/admin.csv` with the header `name,email,password`.
- The password in this CSV is public demo data. Never put a real or reused password there.
- `AdminUserSeeder` validates the row and hashes the password before saving it. `DatabaseSeeder` invokes it outside production.
- Production deliberately skips the demo account; running `AdminUserSeeder` in production fails. Do not remove this guard or add admin credentials back to `.env`.
- To refresh the local/demo account, run `php artisan db:seed --class=AdminUserSeeder`.

When changing the CSV format or seeding behavior, update `tests/Feature/PlantSeederTest.php` and `tests/Feature/AdminUserSeederTest.php`. Verify that the production guard still blocks demo credentials.
