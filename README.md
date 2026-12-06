# HerbGuard

HerbGuard is a Laravel application for browsing herbal plants, tracking intake, and scanning plant images.

## Local development

Follow these steps for a new local installation. Commands are shown for Windows PowerShell; on macOS or Linux, use the equivalent shell commands.

### Prerequisites

Install and make available on your `PATH`:

- [Git for Windows](https://git-scm.com/downloads/win)
- [PHP for Windows](https://windows.php.net/download/) 8.4.1 or newer, with the extensions required by Laravel and `pdo_mysql`
- [Composer](https://getcomposer.org/download/) 2
- [MySQL Community Server](https://dev.mysql.com/downloads/installer/) 8 or a compatible MySQL server
- [Node.js](https://nodejs.org/en/download) 20.19 or newer (or 22.12 or newer); npm is included with Node.js

Check which PHP and Node versions your terminal will use:

```powershell
php -v
php -m
composer --version
node --version
npm --version
```

If PHP dependencies report a missing extension, enable it for the PHP CLI used by Composer and retry. In particular, `pdo_mysql` is needed to connect to MySQL.

### 1. Get the project

```powershell
git clone https://github.com/beetoy/HerbGuard.git
Set-Location HerbGuard
```

If you already have a checkout, open PowerShell in its project directory instead.

### 2. Create a MySQL database and application user

Start the MySQL server, then connect with an administrator account:

```powershell
mysql -u root -p
```

At the MySQL prompt, create a database and a dedicated user. Replace the example password with a strong, unique local password:

```sql
CREATE DATABASE herbguard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'herbguard'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-strong-password';
GRANT ALL PRIVILEGES ON herbguard.* TO 'herbguard'@'127.0.0.1';
EXIT;
```

Laravel migrations create the application's tables, but do not create the database itself.

### 3. Configure the local environment

Create `.env` from the checked-in template, then open it in a text editor:

```powershell
Copy-Item .env.example .env
notepad .env
```

Set the database values to match the database and user created above:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=herbguard
DB_USERNAME=herbguard
DB_PASSWORD=replace-with-a-strong-password
```

Keep `.env` private and local: do not commit it or put real credentials in `.env.example`. The setup command creates `.env` if it is missing, but it does not overwrite an existing one.

### 4. Install dependencies and initialize the application

From the project directory, run:

```powershell
composer run setup
```

This project setup script installs Composer and npm dependencies, generates the Laravel application key, runs database migrations, imports plants and medicinal uses from `database/data/herbal_plants_dataset.csv`, and builds the frontend assets into `public/build`. It needs the MySQL server running and the `.env` database settings configured first.

Run this setup command once for a fresh environment. It generates an application key; do not casually regenerate the key later, as doing so can make data encrypted with the previous key unreadable.

### 5. Start the development services

```powershell
composer run dev
```

This starts the Laravel web server, queue listener, and Vite development server. Open the URL printed by Laravel (normally <http://127.0.0.1:8000>). Keep the terminal open while using the app; press `Ctrl+C` to stop the services.

### 6. Verify the installation

In another terminal opened at the project directory, these commands show the Laravel configuration and migration status and run the test suite:

```powershell
php artisan about
php artisan migrate:status
php artisan test
```

Tests use in-memory SQLite and do not modify the local MySQL database.

### Demo admin and optional integrations

Local/demo setup creates or updates an admin using the public demo data in `database/data/admin.csv`. Check that file for the demo login details. Its password is public demo data: change it before any non-demo use. The demo admin seeder is disabled in production. To recreate or update this local/demo account later, run `php artisan db:seed --class=AdminUserSeeder`.

Plant scanning, AI-generated guidance, outgoing email, and Google sign-in require provider credentials and are not enabled by setup alone. Add your own credentials to the local `.env` only if you need those integrations:

- Set `PLANT_ID_API_KEY` and/or `GEMINI_API_KEY` for the corresponding plant scanning features.
- Configure the mail settings for email features.
- For Google sign-in, set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, then register `http://127.0.0.1:8000/auth/google/callback` as an authorized redirect URI in Google Cloud Console. The URI must match exactly.

Database and service credentials must be provided separately on each machine. Never copy real secrets into `.env.example` or commit `.env`.

### Troubleshooting

- **`could not find driver`**: enable `pdo_mysql` in the PHP CLI configuration and confirm it appears in `php -m`.
- **Connection refused / access denied**: confirm MySQL is running and verify `DB_HOST`, `DB_PORT`, database name, username, and password in `.env`.
- **Composer platform requirement errors**: run `composer check-platform-reqs` and install or enable the missing PHP extension(s).
- **Stale configuration after changing `.env`**: run `php artisan config:clear`, then retry.
- **Frontend assets missing or stale**: run `npm ci` and `npm run build`.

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
