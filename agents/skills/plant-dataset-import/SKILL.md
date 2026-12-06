---
name: plant-dataset-import
description: Use when changing HerbGuard's bundled plant CSV, CSV/XLSX import or export, plant dataset schema, or plant seeding.
---

# Plant dataset import and export

## Source of truth

- Bundled data: `database/data/herbal_plants_dataset.csv`.
- Import/export schema: `PlantDatasetTransferService::HEADERS` in `app/Services/PlantDatasetTransferService.php`.
- Seeder entry point: `database/seeders/PlantSeeder.php`.
- Admin upload and export routes are registered in `routes/web.php` and handled by `PlantAdminController`.

## Implementation rules

- Reuse `PlantDatasetTransferService`; it supports CSV and XLSX, normalizes header names, and requires `scientific_name`.
- Rows sharing a scientific name represent one plant with one or more medicinal uses. Preserve grouping and the plant-to-uses relationship.
- Imports replace the stored uses for each imported plant and run database writes inside a transaction. Preserve those semantics unless the request explicitly changes them.
- Validate or update the shared header list and import/export behavior together. Keep the bundled seeder on the plant dataset CSV.
- Do not mix in `database/data/admin.csv`; that file contains public demo account data.

## Validation

Add focused coverage in `tests/Feature/PlantSeederTest.php`. Run `php artisan test`; the bundled CSV test checks imported plants and medicinal-use data.
