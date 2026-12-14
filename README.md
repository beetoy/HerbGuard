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

The Vercel deployment uses the repository's root `Dockerfile` and Vercel's Container Runtime, which is currently in beta. Vercel provides the web runtime and HTTPS, but the application still needs an external MySQL database and private, persistent object storage for scan images and profile photos. Check current Vercel and provider pricing and limits before launch.

### Required services

- A Vercel project with the **Container** framework selected and the repository's root `Dockerfile` as its build.
- A production MySQL 8-compatible database reachable from Vercel. Use the provider's TLS and network access controls; never expose an unrestricted MySQL listener.
- A private S3-compatible bucket. The application stores private media using the configured `PRIVATE_FILESYSTEM_DISK`; set it to `s3` in production.
- An external scheduler that can make authenticated HTTPS requests. Vercel Hobby cron jobs run no more than once per day, which is insufficient for HerbGuard's three daily reminder times.

### Configure Vercel

1. Import the GitHub repository into Vercel. Select **Container** as the project framework if Vercel does not select it automatically. If using the Vercel CLI, link the project and run `npx vercel project update --framework container --yes`.
2. Set production environment variables in the Vercel project settings. Do not put secrets in Git or Docker build arguments. Configure at least:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-project.vercel.app
   APP_KEY=base64:...
   APP_TIMEZONE=Asia/Manila
   LOG_CHANNEL=stderr
   DB_CONNECTION=mysql
   DB_HOST=...
   DB_PORT=3306
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   PRIVATE_FILESYSTEM_DISK=s3
   B2_KEY_ID=...
   B2_APPLICATION_KEY=...
   AWS_DEFAULT_REGION=...
   AWS_BUCKET=...
   AWS_ENDPOINT=https://s3.<region>.backblazeb2.com
   SCHEDULER_TOKEN=...
   ```

   Generate one application key with `php artisan key:generate --show` in a trusted local environment. Keep the same key across deployments. Use a long random scheduler token and keep the object-storage bucket private. Add SMTP, Google OAuth, `PLANT_ID_API_KEY`, and `GEMINI_API_KEY` values only when those integrations are enabled. Configure Preview variables separately and use non-production services there.

3. For Backblaze B2, set `B2_KEY_ID` to the bucket-scoped key ID and `B2_APPLICATION_KEY` to its application key. Other S3 providers can use `AWS_ACCESS_KEY_ID` and `AWS_SECRET_ACCESS_KEY`. Keep the bucket private and give the application key only the access it needs. For other S3-compatible providers, set `AWS_ENDPOINT` and `AWS_USE_PATH_STYLE_ENDPOINT` as required.
4. Deploy the container. The Docker build compiles frontend assets and installs production PHP dependencies. The container serves Laravel's `public/` directory and listens on Vercel's `PORT`. No Nginx or `storage:link` setup is required on Vercel.

### Initialize and maintain the database

Do not run migrations or seeders from the Docker build or automatically at each container startup. Run them once from a trusted deployment environment configured with the production database credentials:

```sh
php artisan migrate --force
php artisan db:seed --force
```

The seeder imports the bundled plant CSV and skips the public demo admin in production. Provision a production admin through a secure, deployment-specific process before opening the app to users. Back up the database and object storage.

### Scheduled reminders and health

HerbGuard runs its intake reminder command at 9:00, 12:00, and 18:00 in `APP_TIMEZONE` (default `Asia/Manila`). The protected `GET /internal/scheduler/run` endpoint runs Laravel's scheduler only when sent `Authorization: Bearer <SCHEDULER_TOKEN>`. Configure an external scheduler to call this endpoint every minute over HTTPS; Laravel uses `APP_TIMEZONE` to decide which tasks are due. The endpoint fails closed when the token is not configured.

The application health endpoint is `GET /up`. After deployment, verify health, login, private file upload/read/delete, email delivery if enabled, and scheduled reminders.

## Credential hygiene

If credentials previously committed in this repository are still active, revoke or rotate them with their providers before deployment. Removing them from the current template does not erase them from Git history.

## CI, staging, and deployment

GitHub Actions runs the Laravel test suite, builds the frontend, and builds the deployment container for pull requests targeting `staging` and pushes to `staging`. A successful check does not automatically deploy the application. Deploy approved changes to Vercel only after the `tests-and-build` check passes, and run any required database migrations separately.

Protect `staging` in GitHub under **Settings > Branches** and require the `tests-and-build` check before merging. Vercel deployment settings and environment variables are managed separately from GitHub Actions.

Dependabot checks Composer, npm, and GitHub Actions dependencies weekly, grouping updates by ecosystem.

## Copilot agents and skills

Project-wide agent instructions are in `AGENTS.md`. They apply to workspace tasks in VS Code and are loaded by the SDK runner. The single project agent and task-focused skills are in `agents/` and `agents/skills/`, registered for VS Code in `.vscode/settings.json`. Skills cover plant data, demo admin seeding, scanning, intake reminders, and Blade UI work.

## Using the HerbGuard development agent

In VS Code, open Copilot Chat, select **Agent** mode (not **Ask**), then select **HerbGuard** from the agent picker. The agent can inspect and edit project files, run relevant tools, and validate requested changes.

The optional `node scripts/use-agents.mjs` command starts a separate Copilot SDK session and requires an explicit task and an authenticated Copilot SDK runtime. Running it without a task prints instructions for using the agent in Copilot Chat. It is not required for using the agent in VS Code. The agent's five task-focused skills cover plant data, demo admin seeding, scanning, intake reminders, and Blade UI work.

## Contributing

See the [Laravel contribution guide](https://laravel.com/docs/contributions) and [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## License

This project is open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
