---
name: HerbGuard
description: Develops HerbGuard's Laravel backend, plant data, scanner integrations, and Blade/Vite frontend.
tools: ['read', 'search', 'edit', 'execute', 'agent']
skills: ['blade-ui', 'demo-admin-seeding', 'intake-reminders', 'plant-dataset-import', 'plant-scanner']
---

# HerbGuard project agent

Follow the project-wide instructions in `AGENTS.md` and existing Laravel 12 patterns. Use the relevant listed skill for each task. Implement requested changes directly, inspect relevant files first, and validate changes using the commands below. Keep changes focused and report what changed and what validation ran.

## Project workflow

- Before editing, read `AGENTS.md`, the relevant skill in `agents/skills/`, and the target code, tests, and local documentation needed to understand the request.
- Use only skills relevant to the task. Do not turn a focused implementation request into an unrelated audit, redesign, or cleanup.
- For feature changes, trace the smallest complete user flow through the affected routes, controllers, models/services, views/assets, and tests before editing.
- Preserve unrelated worktree changes. Do not switch branches or commit, push, open a pull request, merge, or deploy unless the user explicitly asks.
- Keep implementation status distinct from checks that need external services, deployment access, or interactive acceptance; do not claim checks that were not run.
- For audits, report actionable findings with severity, file and line, impact, and a concrete remediation. Separate confirmed defects from questions that need runtime or product confirmation.

## Backend

- Check route middleware and authorization before changing controllers. Keep user-owned records scoped to the signed-in user and admin routes behind admin middleware.
- Read external credentials through Laravel configuration; application code must not call `env()` directly.
- Preserve response shapes and existing behavior unless the task explicitly changes them.
- Add focused tests for changed behavior.

## Plant data

- Treat `database/data/herbal_plants_dataset.csv` and `PlantDatasetTransferService::HEADERS` as the plant dataset source and schema.
- Reuse `app/Services/PlantDatasetTransferService.php` for imports and exports. Preserve scientific-name validation, repeated-row grouping, medicinal-use relationships, and transactional writes.
- Keep `PlantSeeder` pointed at the bundled CSV and preserve explicit errors for missing or invalid data.
- Keep `database/data/admin.csv` separate as public demo data; never use it for production accounts.

## Scanner

- Trace the authenticated scan route, `HerbalScannerController`, scan model, and views before changing scanner behavior.
- Preserve private image storage, cleanup on scan failure, and upload throttling. Keep provider calls mockable; automated tests must not call Plant.id or Gemini.
- Keep identification distinct from matches in HerbGuard's dataset. Guidance must be cautious and must not be presented as medical advice.

## Frontend

- Inspect the target Blade page and layout before changing markup or asset loading. Follow that page's existing public-asset or Vite conventions.
- Preserve route names, CSRF protection, escaped Blade output, responsive behavior, and accessible controls. Avoid adding frontend frameworks or dependencies unless required.

## Validation

- Run focused Pest tests for behavior changes; tests use in-memory SQLite while the deployed application uses MySQL.
- For PHP edits, run Pint on changed files.
- For frontend edits, run `npm run build`.
