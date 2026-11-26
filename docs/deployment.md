# Craftsman Journal deployment and operations

This is a reproducible preparation/runbook for a Linux host with PHP-FPM and Nginx, or an equivalent managed Laravel host. It does not provision a server, create a hosting account, or claim the demo has been deployed. Commands below are Linux shell commands unless labeled PowerShell. Replace the example domain, user, PHP binary/socket, and paths with verified values from your host.

For a first student deployment on a free shared PHP host, follow [Student hosting: a free-first Laravel deployment activity](student-hosting.md). It provides an alwaysdata/SQLite walkthrough, an optional Supabase PostgreSQL exercise, and the additional requirements for Render or a separate Netlify frontend. The managed shared-host activity uses the provider's PHP site configuration rather than the Nginx/root-access steps below.

The application targets Laravel 13 and PHP 8.3–8.5. It uses plain CSS and does not require a Node production process. Install exactly the Composer lockfile versions. Livewire/Inertia activities are separate applications; their asset builds are not part of this Blade demo.

## Local queue and mail exercise

Complete the demo README setup and migrations. The local environment uses:

    QUEUE_CONNECTION=database
    MAIL_MAILER=log

The standard jobs/cache migrations are included. Mail is written to the local log; no external email is sent by the log transport.

From the demo directory:

```powershell
php artisan config:clear
php artisan journal:summary --user=1
php artisan queue:work --once --tries=3 --timeout=60
Get-Content storage/logs/laravel.log -Tail 50
php artisan queue:failed
php artisan schedule:list
```

Replace user 1 with an existing local user. An invalid/missing selected user returns a non-zero exit code. Omitting --user queues one job per user. --once processes at most one pending job; if another job was already queued, it may run first. A continuous local worker uses:

```powershell
php artisan queue:work --tries=3 --timeout=60
```

Stop with Ctrl+C when finished. A separate terminal can run php artisan schedule:work for local timer practice. The application schedules journal:summary on Monday at 08:00 in its configured timezone, UTC by default. To use Malaysia time, append ->timezone('Asia/Kuala_Lumpur') to the schedule and inspect schedule:list.

SendJournalSummary receives a user ID, reloads the user when executing, counts their current posts, and sends JournalSummary. A deleted user is safely skipped. A failed transport can retry. The sample illustrates queue mechanics, not exactly-once notification delivery; production messaging needs recipient preferences and deliberate duplicate handling.

## Preconditions for production

- A verified application revision with passing feature tests and a tested PHP/database combination.
- A host with PHP-FPM 8.3–8.5, Composer 2, and Laravel-required extensions. SQLite needs pdo_sqlite/sqlite3; a MySQL deployment needs pdo_mysql.
- An HTTPS domain and a web server that exposes only public/.
- Persistent database/storage paths that survive releases.
- Protected environment configuration and a stable application key.
- A supervised queue worker, a scheduler timer, and observable logs.
- A database/upload backup and a restore rehearsed in staging.

Do not copy the local seeded SQLite database to production or run DatabaseSeeder there. The documented alice/bob/admin credentials are local fixtures.

## Production environment

Create a new protected environment file for the production installation; do not commit it. Example values:

```dotenv
APP_NAME="Craftsman Journal"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://journal.example.com
APP_KEY=
# Only when a load balancer or proxy ends HTTPS before Nginx: list its IPs/CIDRs.
# TRUSTED_PROXIES=

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/journal/shared/database.sqlite

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=90

# Choose your provider's correct SMTP settings.
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-user
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=journal@example.com
MAIL_FROM_NAME="Craftsman Journal"
```

The sample environment is not valid until populated with your host/provider values. Confirm the provider's TLS configuration rather than blindly copying a port. For a staging demo that should only log mail, retain MAIL_MAILER=log.

For MySQL, replace the SQLite connection/database lines with your DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, and DB_PASSWORD. Create the database through the host's administration tools before migrations. Changing drivers does not migrate existing records. Test engine-specific SQL against the chosen engine.

Generate APP_KEY only for the first installation. Preserve it on all later releases. Key rotation is a distinct planned operation because it affects encrypted data and sessions.

## Release layout

![A reviewed Journal application is exported into a versioned release. The current symlink selects that release, whose environment and storage symlinks point to shared persistent files. SQLite uses an optional absolute database path.](assets/deployment-layout.svg)

_Figure. A prepared application release changes independently of the shared environment, uploads, and database. The timestamp is an example release name._

All paths below are relative to `/var/www/journal/`, except the explicitly labeled SQLite configuration value.

| Path                                | Purpose                                                                                                                                                                                       |
| ----------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `source/`                           | Course repository checkout used to select an exact reviewed commit. `git archive` exports only `examples/craftsman-journal` into the new release.                                             |
| `releases/20261003T120000Z/`        | One prepared application version, including its source, installed Composer dependencies, public files, and release-local `bootstrap/cache`.                                                   |
| `current`                           | Symlink to the active release. Nginx uses `current/public`; workers and the scheduler use `current/artisan`.                                                                                  |
| `releases/20261003T120000Z/.env`    | Symlink to `shared/.env`, so every release reads the protected production settings and stable application key.                                                                                |
| `releases/20261003T120000Z/storage` | Symlink to `shared/storage`, so uploads and runtime files survive a release switch.                                                                                                           |
| `shared/.env`                       | Protected production environment file, created once and maintained outside Git.                                                                                                               |
| `shared/storage/`                   | Persistent public uploads, private attachments, logs, sessions, and other Laravel storage files.                                                                                              |
| `shared/database.sqlite`            | Persistent database file only when SQLite is selected. Set `DB_DATABASE=/var/www/journal/shared/database.sqlite` to this absolute path; use the configured database server for MySQL instead. |

The deployment account owns release files; the PHP/worker account needs appropriate owner/group write permission for shared/storage, the SQLite parent/database if used, and bootstrap/cache. Configure your host's ACL/group arrangement; do not use chmod 777. Each process must read the same environment and persistent storage.

## Build a release from a reviewed commit

These commands assume the directory exists, the deployment user has the required access, and source is a checkout of a course repository you can read, such as your own copy or an instructor-provided mirror. A private repository needs a read-only deploy key on the server (see `student-hosting.md`). Clone it once if needed:

```bash
git clone YOUR-COURSE-REPOSITORY-URL /var/www/journal/source
```

Update that checkout without rewriting published Git history and select the reviewed commit:

```bash
cd /var/www/journal/source
git fetch origin
# Set this to the exact reviewed commit, not an unreviewed moving branch:
journalCommit=YOUR_REVIEWED_COMMIT_SHA
journalRelease="/var/www/journal/releases/$(date -u +%Y%m%dT%H%M%SZ)"
mkdir -p "$journalRelease"
git archive "$journalCommit":examples/craftsman-journal | tar -x -C "$journalRelease"
```

git archive exports the application subdirectory without vendor, local .env, uploaded files, or the development database. Do not substitute a commit you have not reviewed. Keep the previous release available for code recovery.

On the first installation only, prepare shared storage/environment/database:

```bash
mkdir -p /var/www/journal/shared/storage
cp -a "$journalRelease/storage/." /var/www/journal/shared/storage/
cp "$journalRelease/.env.example" /var/www/journal/shared/.env
touch /var/www/journal/shared/database.sqlite
# Edit the shared .env for production before continuing.
```

For every release, connect persistent data and install dependencies:

```bash
mv "$journalRelease/storage" "$journalRelease/storage.initial"
ln -s /var/www/journal/shared/storage "$journalRelease/storage"
ln -s /var/www/journal/shared/.env "$journalRelease/.env"
cd "$journalRelease"
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
composer check-platform-reqs --no-dev
```

Configure permissions using your host's verified runtime account before Artisan commands that write cache/logs. On a brand-new production installation only:

```bash
php artisan key:generate --force
```

Do not run this command on later releases.

## Migrate, switch, and verify

Before applying a schema change, back up the database and storage and verify that the previous release is compatible with the expanded schema. Backwards-compatible migrations let the existing release continue operating while the new release is prepared. Changes that drop/rename fields need a deliberate maintenance or expand-and-contract plan.

```bash
cd "$journalRelease"
php artisan migrate --force
php artisan storage:link
php artisan optimize
ln -sfn "$journalRelease" /var/www/journal/current
php artisan queue:restart
```

Do not run migrate:fresh, db:seed, or key:generate during normal releases. The application uses only public CSS, so npm is unnecessary here. A separately built starter-kit frontend needs its own locked npm build artifacts.

After switching, use the host's PHP-FPM/opcache reload method when needed and restart the supervised worker. queue:restart asks existing workers to exit after their current job; the process manager must relaunch them. Its restart signal must use a shared cache store.

Configuration caching means application code should use config(), not env() outside configuration files. Rebuild caches and restart long-running processes after changing environment values.

## Web server

Laravel's official deployment guide includes an Nginx configuration. The important invariants for this app are:

```nginx
server {
    listen 80;
    server_name journal.example.com;
    root /var/www/journal/current/public;
    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

This example is the HTTP application block. Configure a valid TLS certificate and HTTPS redirect using the host's supported process before production login. Verify the actual FPM socket/binary and request-body limits. A PHP 8.4 host, for example, has a different socket. Test the final Nginx configuration before reload. Do not expose the repository root, private storage, environment file, or a development error/debug dashboard.

The public cover symlink exposes only storage/app/public. Private attachments remain on the local disk and require authentication plus PostPolicy::downloadAttachment through posts.attachment.

## Supervised worker and scheduler

Example Supervisor program, assuming a verified www-data runtime user and the shown binary:

```ini
[program:journal-worker]
command=/usr/bin/php /var/www/journal/current/artisan queue:work database --sleep=3 --tries=3 --timeout=60 --max-time=3600
directory=/var/www/journal/current
user=www-data
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=90
redirect_stderr=true
stdout_logfile=/var/www/journal/shared/storage/logs/worker.log
```

Adapt the user, binary, and process manager to your host. Worker timeout 60 seconds is below the default database retry-after of 90 seconds. Review these together when changing job durations. A supervisor restart must resolve current to the new release.

Production scheduling needs one timer:

```cron
* * * * * cd /var/www/journal/current && /usr/bin/php artisan schedule:run >> /var/www/journal/shared/storage/logs/scheduler.log 2>&1
```

Use the same runtime account/environment as the application. Avoid multiple identical timer entries. Inspect schedule:list to confirm weekly summary timing. withoutOverlapping prevents simultaneous command runs through a cache lock; it does not deduplicate mail jobs already queued.

## Smoke checks

1. Request the health route (/up) and /posts over HTTPS.
2. Confirm anonymous users see published posts and cannot read a draft.
3. Register/log in with a real staging account, create/edit a valid entry, and test invalid input.
4. Use a second account to confirm edit/update/delete/private-download denial.
5. Upload a public cover and private attachment; replace and remove them; verify storage cleanup.
6. Obtain an API token, read owned posts, create/delete a test entry, revoke the token, and confirm 401 afterward.
7. Queue a summary for the staging account, process it, and inspect actual configured delivery.
8. Confirm logs/failed-job monitoring, application timezone, cookie behavior, and data persistence after a release switch.

Never put passwords/tokens or private file bytes in saved smoke-check reports.

## Backups and recovery

Back up the database and uploads together at a consistent point. For SQLite, use the SQLite backup mechanism or quiesce writes before copying; a casual live-file copy is not a dependable backup. For a database server, use its supported dump/snapshot tooling and retention controls. Protect backups because they contain user content and credentials/hashes.

Rehearse restoration into an isolated staging environment, with outgoing mail disabled or logged. Verify users, posts, tags, file paths, and private authorization after restoring.

A code recovery changes current to a previous verified release and restarts processes only if that code supports the current schema:

```bash
journalPreviousRelease=/var/www/journal/releases/PREVIOUS_VERIFIED_RELEASE
# Verify that this path exists and that schema compatibility was reviewed.
ln -sfn "$journalPreviousRelease" /var/www/journal/current
cd /var/www/journal/current
php artisan optimize
php artisan queue:restart
```

Do not automatically run migrate:rollback: down() can drop data, and old code may still be incompatible. Prefer a reviewed forward repair or a planned backup restoration with understood data-loss boundaries.

## CI scope

The containing course repository has an active root .github/workflows/tests.yml with working-directory examples/craftsman-journal. The demo's nested .github/workflows/tests.yml is a template for extracting this app into a standalone repository; GitHub does not discover nested workflow files in the containing repository.

CI installs Composer lockfile dependencies, checks Pint formatting, and runs PHP feature tests on PHP 8.3/SQLite. It does not deploy the app or prove a production database/worker/mail integration. Run those staging checks separately.

## Official references

- [Laravel deployment](https://laravel.com/docs/13.x/deployment)
- [Configuration](https://laravel.com/docs/13.x/configuration)
- [Queues](https://laravel.com/docs/13.x/queues)
- [Task scheduling](https://laravel.com/docs/13.x/scheduling)
- [Mail](https://laravel.com/docs/13.x/mail)
- [GitHub Checkout action](https://github.com/actions/checkout)
- [PHP setup action](https://github.com/shivammathur/setup-php)

Reviewed for this course on 3 October 2026.
