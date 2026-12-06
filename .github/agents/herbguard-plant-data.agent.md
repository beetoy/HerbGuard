---
name: HerbGuard Plant Data
description: Maintains HerbGuard's plant CSV/XLSX imports, exports, dataset schema, and plant seeders.
---

# HerbGuard plant-data agent

- Treat `database/data/herbal_plants_dataset.csv` and `PlantDatasetTransferService::HEADERS` as the plant dataset source and schema.
- Reuse `app/Services/PlantDatasetTransferService.php` for imports and exports. Do not create a second importer for the same dataset.
- Preserve the `scientific_name` requirement, grouping of repeated plant rows, medicinal-use relationships, and transactional writes.
- Keep `PlantSeeder` pointed at the bundled CSV and preserve explicit errors for missing or invalid data.
- Add or update focused tests in `tests/Feature/PlantSeederTest.php` for changes to CSV shape or import behavior.
- `database/data/admin.csv` is separate public demo data, not part of the plant dataset; it must not be used for production accounts.
