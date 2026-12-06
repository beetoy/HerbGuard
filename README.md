# HerbGuard

HerbGuard is a Laravel application for browsing herbal plants, tracking intake, and scanning plant images.

## Local development

Requirements: PHP 8.4.1 or newer with `pdo_mysql`, Composer, Node.js, npm, and a MySQL database/user.

For a fresh checkout, create a MySQL database and user, copy the template, then set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` to match. Laravel migrations create tables, but they do not create the MySQL database itself.

```powershell
Copy-Item .env.example .env
```

After configuring `.env`, run the setup script:

```sh
composer run setup
```

It installs dependencies, generates an application key, runs migrations, imports plants and medicinal uses from `database/data/herbal_plants_dataset.csv`, and builds the frontend. It preserves an existing `.env`.

The database seeder creates an admin during local/demo setup by reading `database/data/admin.csv`; edit that file to change the demo admin. Its password is public demo data, so do not use this account in production. The demo admin seeder is disabled in production.

To create or update the local/demo admin separately later, run:

```sh
php artisan db:seed --class=AdminUserSeeder
```

```sh
php artisan serve
```

The setup leaves third-party integrations unconfigured. Add your own `PLANT_ID_API_KEY`, `GEMINI_API_KEY`, mail credentials, or Google OAuth credentials to your local `.env` if you need those features. Database and service credentials must be provided separately on each machine; do not copy real secrets into `.env.example` or commit `.env`.

For local Google sign-in, set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, then register `http://127.0.0.1:8000/auth/google/callback` as an authorized redirect URI in Google Cloud Console. The URI must match exactly.

## Production deployment

These steps target a conventional Linux host or PHP application platform. Platform-specific build and process configuration depends on your host.

### Host requirements

- PHP 8.4.1+ with `pdo_mysql` and the extensions required by `composer check-platform-reqs`
- MySQL and a database/user for HerbGuard
- A web server configured to serve the Laravel `public/` directory, not the repository root
- HTTPS, writable Laravel `storage/` and `bootstrap/cache/` directories, and persistent storage for `storage/app/private` (uploaded scan and profile images)
- Node.js/npm in the build environment for compiling frontend assets; Node.js is not needed at runtime

### Build and configure

1. Install production PHP dependencies and build assets:

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader
   npm ci
   npm run build
   ```

2. Set environment variables in the hosting platform's secret/environment settings. Do not commit `.env` or paste real credentials into `.env.example`. At minimum configure:

   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`
   - A unique `APP_KEY` generated for this deployment (`php artisan key:generate --show` can generate one to enter in the host's secret settings). Do not replace it casually after deployment; encrypted application data may become unreadable.
   - Production MySQL connection values (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
   - `SESSION_SECURE_COOKIE=true`
   - SMTP settings (`MAIL_MAILER=smtp` and the provider's host, port, credentials, and sender address) for login codes, password resets, and email notifications
   - `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI=https://your-domain/auth/google/callback` if Google sign-in is enabled; register that exact callback URL with Google
   - `PLANT_ID_API_KEY` and `GEMINI_API_KEY` if plant scanning and AI-generated guidance are enabled

3. Run database setup after the production environment is configured:

   ```sh
   php artisan migrate --force
   php artisan db:seed --force
   ```

   Run `db:seed` to import the plant dataset. The demo admin is skipped in production; provision a production admin separately using a secure, deployment-specific process.

4. Configure the web server's document root to `public/`, grant the app user write access to `storage/` and `bootstrap/cache/`, and ensure uploaded files under `storage/app/private` survive releases/restarts. Back up the database and uploaded files.

### Scheduled tasks and health

HerbGuard sends intake reminders at 9:00, 12:00, and 18:00 in the configured application timezone. Configure the host scheduler to run Laravel's scheduler every minute:

```cron
* * * * * cd /path/to/herbguard && php artisan schedule:run >> /dev/null 2>&1
```

The application health endpoint is `GET /up`.

## Credential hygiene

If credentials previously committed in this repository are still active, revoke or rotate them with their providers before deployment. Removing them from the current template does not erase them from Git history.

## CI, staging, and deployment

GitHub Actions runs the Laravel test suite and builds the frontend for pull requests targeting `staging` and pushes to `staging`. A push to `staging` triggers Laravel Forge only after those checks pass.

Set `staging` as the repository's default branch in GitHub under **Settings > General > Default branch** so new pull requests target it by default. The `staging` branch already exists. Protect it in **Settings > Branches** and require the `tests-and-build` check before merging.

For Forge deployments:

1. Configure the Forge site to deploy from the `staging` branch and copy its deployment webhook URL.
2. Add that URL as the `FORGE_DEPLOY_WEBHOOK` Actions secret under **Settings > Secrets and variables > Actions**. Keep the URL private.
3. Disable any separate Forge deploy-on-push integration so deployment happens only after GitHub Actions succeeds.

Merging a pull request into `staging` runs CI, then invokes the Forge deployment webhook. Dependabot checks Composer, npm, and GitHub Actions dependencies weekly, grouping updates by ecosystem.

## Copilot agents and skills

Project-wide agent instructions are in `AGENTS.md`. They apply to workspace tasks in VS Code and are loaded by the SDK runner. The single project agent and task-focused skills are in `agents/` and `agents/skills/`, registered for VS Code in `.vscode/settings.json`. Skills cover plant data, demo admin seeding, scanning, intake reminders, and Blade UI work.

## Using the HerbGuard development agent

In VS Code, open Copilot Chat, select **Agent** mode (not **Ask**), then select **HerbGuard** from the agent picker. The agent can inspect and edit project files, run relevant tools, and validate requested changes.

The optional `node scripts/use-agents.mjs` command starts a separate Copilot SDK session and requires an explicit task and an authenticated Copilot SDK runtime. Running it without a task prints instructions for using the agent in Copilot Chat. It is not required for using the agent in VS Code. The agent's five task-focused skills cover plant data, demo admin seeding, scanning, intake reminders, and Blade UI work.

## Contributing

See the [Laravel contribution guide](https://laravel.com/docs/contributions) and [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## License

This project is open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
