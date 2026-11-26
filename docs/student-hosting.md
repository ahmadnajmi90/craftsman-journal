<a id="student-hosting-a-free-first-laravel-deployment-lab"></a>

# Student hosting: a free-first Laravel deployment activity

This companion guide teaches deployment of **Craftsman Journal**, the PHP application in `examples/craftsman-journal`. The repository root is the React/TanStack course website; selecting that root as a Laravel project will not work. Start with the [local setup](../README.md), then use Activity A for the complete Blade application. Activity B adds PostgreSQL; the container and separate-frontend options are later extensions.

Provider plans and prices below were checked on **4 October 2026**. Recheck the linked limits before creating an account or choosing a paid plan. These are documented deployment exercises, not records of a remote deployment performed for this course. Existing local SQLite tests do not verify a provider, PostgreSQL, or cloud file storage.

## Choose the exercise

| Option                                               | What it teaches                                                                                               | Boundary                                                                                                   |
| ---------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| **Activity A: alwaysdata Free + SQLite**             | PHP hosting, public document root, HTTPS, environment configuration, persistent data, and a second deployment | Personal, non-profit learning use; small resource allowance; no background service                         |
| **Activity B: Laravel host + Supabase Postgres**     | Remote SQL, TLS, schema isolation, and engine differences                                                     | Supabase supplies the database; Laravel still needs a PHP host and persistent uploads                      |
| **Optional: Render Docker + external data services** | Container build/startup and separated persistence                                                             | Additional Docker/startup/storage work is required; the current demo has no Render Docker deployment files |
| **Optional: Netlify frontend + Laravel API**         | Separate browser frontend, CORS, and API authentication                                                       | Netlify hosts the frontend; the PHP application runs on another host                                       |

alwaysdata Free provides **1 GB disk and 256 MB RAM**, restricts websites to the account's `ACCOUNT.alwaysdata.net` address, prohibits use for profit, and does not support background services. Disk includes files, mail, and databases. Its Laravel offering describes the free tier as personal use. This makes it a suitable first exercise for a small student demonstration; it does not establish capacity for a real business application. [Plan limits and restrictions](https://help.alwaysdata.com/en/docs/admin-billing/billing/public-cloud-prices/), [Laravel hosting](https://www.alwaysdata.com/en/laravel-hosting/).

A paid continuation is optional. alwaysdata **Small is €6/month with monthly payment, or €5/month equivalent with annual payment, excluding VAT**. Laravel Cloud **Starter is US$5/month plus resource usage**, including US$5 in monthly usage credits; that credit is not a recurring free hosting plan or a flat US$5 total bill. Check the resource estimate and spending controls before choosing it. [alwaysdata prices](https://help.alwaysdata.com/en/docs/admin-billing/billing/public-cloud-prices/), [Laravel Cloud pricing](https://laravel.com/cloud/pricing).

<a id="lab-a-alwaysdata-free-with-persistent-sqlite"></a>

## Activity A: alwaysdata Free with persistent SQLite

### 1. Prepare and connect

Use a new, non-profit practice installation and non-sensitive demonstration data. Complete the local tests first. Do not upload the local `.env`, seeded database, fixture accounts, logs, or existing uploads.

If you added the beginner `/lab` exercises, remove those local route declarations, their unused imports, and their practice controllers/views from the deployment copy first. This includes the read-only database inspection route and optional fixture search. Keep the corresponding valid migration history; do not edit a migration already applied to shared infrastructure. Retain your separate local learning copy.

Create the provider account, choose a supported **PHP 8.3–8.5** version in the panel, and configure an SSH user. Match the site's PHP version with the account's CLI PHP version. alwaysdata documents **Environment > PHP** for the CLI default, includes Composer 2, and provides SSH access without root access. [PHP configuration](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/), [Composer](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/packages/), [SSH connection details](https://help.alwaysdata.com/en/docs/web-hosting/remote-access/ssh/).

From local PowerShell, Bash, or Zsh, replace `ACCOUNT` and the SSH username with the values shown in your panel:

```sh
ssh ACCOUNT@ssh-ACCOUNT.alwaysdata.net
```

All remaining Activity A commands are **Bash commands on the host**, not native PowerShell commands. Verify the server fingerprint against the panel before accepting it.

```bash
php -v
php -r 'echo PHP_BINARY, PHP_EOL, PHP_VERSION, PHP_EOL;'
php --ini
php -m
composer --version
```

Expected: a compatible PHP version, Composer 2, Laravel-required extensions, and both `pdo_sqlite` and `sqlite3`. Also confirm `fileinfo` for upload validation. If CLI PHP differs from the site's PHP, fix the panel/default binary before installing dependencies. Do not bypass Composer's platform checks.

### 2. Put the correct application on the host

Choose **one** source method. Use the ZIP for the course demo; use Git for your own project.

**Source ZIP method (course demo):** download `craftsman-journal.zip` from the course's Demo page or obtain it from your instructor. In the SSH session, create the web folder:

```bash
mkdir -p "$HOME/www"
```

From a **second local terminal** opened in the folder containing the ZIP, copy it to the host. PowerShell on Windows, macOS, and Linux all include `scp`:

```sh
scp craftsman-journal.zip ACCOUNT@ssh-ACCOUNT.alwaysdata.net:www/
```

Back in the SSH session, extract it. The archive holds one `craftsman-journal` folder, including dotfiles such as `public/.htaccess` and the storage directory sentinels. If `/home/ACCOUNT/www/craftsman-journal` already exists, stop and use the redeployment section instead of extracting over it.

```bash
journalHome="/home/ACCOUNT"
cd "$journalHome/www"
unzip -q craftsman-journal.zip
rm craftsman-journal.zip
journalApp="$journalHome/www/craftsman-journal"
cd "$journalApp"
test -f artisan
test -f composer.lock
```

If `unzip` is unavailable, extract the ZIP locally and upload the `craftsman-journal` folder with an SFTP client such as WinSCP or FileZilla, using the same SSH host and account. Show hidden files first so `public/.htaccess` is included.

**Git method (your own repository):** use this for a project you pushed to GitHub in Toolkit T3, such as an assignment. The course source repository is not a deployment source for learners. A **public** repository clones over HTTPS:

```bash
journalHome="/home/ACCOUNT"
mkdir -p "$journalHome/www"
git clone https://github.com/YOUR-USER/YOUR-REPO.git "$journalHome/www/YOUR-REPO"
```

A **private** repository needs a read-only deploy key created on the host. GitHub's HTTPS clone cannot use your account password.

```bash
journalHome="/home/ACCOUNT"
mkdir -p "$journalHome/www" "$HOME/.ssh"
chmod 700 "$HOME/.ssh"
ssh-keygen -t ed25519 -N "" -C "alwaysdata deploy key" -f "$HOME/.ssh/github_deploy"
cat "$HOME/.ssh/github_deploy.pub"
```

Copy the printed **public** key (the `.pub` line) into the repository's **Settings → Deploy keys → Add deploy key** on GitHub and leave **Allow write access** unticked. The private key file never leaves the host. Then tell SSH to use that key for GitHub and clone:

```bash
cat >> "$HOME/.ssh/config" <<'EOF'
Host github.com
    IdentityFile ~/.ssh/github_deploy
    IdentitiesOnly yes
EOF
chmod 600 "$HOME/.ssh/config"
ssh -T git@github.com
git clone git@github.com:YOUR-USER/YOUR-REPO.git "$journalHome/www/YOUR-REPO"
```

On the first connection, compare the fingerprint with [GitHub's published SSH key fingerprints](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints) before accepting it. `ssh -T` should report a successful authentication and that GitHub does not provide shell access. [Managing deploy keys](https://docs.github.com/en/authentication/connecting-to-github-with-ssh/managing-deploy-keys).

For either repository type, enter the folder containing `artisan` (the repository root of a normal Laravel project) and confirm the revision:

```bash
journalRepo="$journalHome/www/YOUR-REPO"
git -C "$journalRepo" log -1 --oneline
journalApp="$journalRepo"
cd "$journalApp"
test -f artisan
test -f composer.lock
```

Confirm the displayed commit is the revision you intend to deploy. The repository must contain `composer.lock` and must not contain `.env`, `vendor/`, or a database file.

Both methods end in a folder containing `artisan`. The ZIP excludes real environment files, databases, uploads, and dependencies; install those dependencies on the host from the lockfile.

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
```

Stop on an installation error. If a process is killed by the free plan's memory limit, inspect the provider logs and quota. A separately built dependency artifact requires matching supported PHP/extensions and the same lockfile, followed by the host platform check; `--ignore-platform-reqs` is not a fix.

### 3. Create a fresh production environment and database

Run this section **once for a new installation**. The SQLite database belongs outside the document root, at an absolute persistent path. The PHP account must be able to write both the file and its parent directory.

```bash
mkdir -p "$journalHome/private"
chmod 700 "$journalHome/private"

# Stop this new-installation session if the database already exists.
if [ -e "$journalHome/private/journal.sqlite" ]; then
    printf '%s\n' 'Existing database found: use the redeployment section.' >&2
    exit 1
fi
touch "$journalHome/private/journal.sqlite"
chmod 600 "$journalHome/private/journal.sqlite"

# Copy only when no installation environment already exists.
test -f .env || cp .env.example .env
chmod 600 .env
```

If the guard exits, preserve the existing database and use the redeployment section. Never truncate it or replace it with a seeded local file. Use the host's supported ownership/ACL arrangement if PHP cannot access these paths; do not use `chmod 777`.

Edit `.env` privately on the host. Replace every `ACCOUNT` placeholder; retain the other appropriate values from `.env.example`:

```dotenv
APP_NAME="Craftsman Journal"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ACCOUNT.alwaysdata.net
APP_KEY=
TRUSTED_PROXIES=*

DB_CONNECTION=sqlite
DB_DATABASE=/home/ACCOUNT/private/journal.sqlite

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=null
CACHE_STORE=database
QUEUE_CONNECTION=sync

FILESYSTEM_DISK=local
MAIL_MAILER=log
MAIL_FROM_ADDRESS=journal@example.test
MAIL_FROM_NAME="Craftsman Journal"
LOG_LEVEL=debug
```

Remove an old `DB_URL` if present: it can override individual database settings. Keep the same `APP_URL` host throughout the exercise. With secure cookies enabled, sign in over HTTPS.

`TRUSTED_PROXIES=*` is required on alwaysdata. HTTPS ends at alwaysdata's front-end reverse proxy, which reaches PHP over plain HTTP and reports the visitor's original scheme in an `X-Forwarded-Proto` header ([HTTP stack](https://help.alwaysdata.com/en/docs/web-hosting/sites/http-stack/)). Laravel ignores that header unless the proxy is trusted. Without this setting, every link, form action, and redirect is built with `http://`: browsers block the stylesheet as mixed content, and sign-in fails because the secure session cookie is not sent to an `http://` form address. The demo reads this value in `config/trustedproxy.php`. Trusting `*` is acceptable here because alwaysdata's proxy replaces any `X-Forwarded-*` headers that visitors send. Do not set it on your local machine, and on another host use it only when that host documents the same protection; otherwise list the proxy's IP addresses.

`QUEUE_CONNECTION=sync` executes dispatched jobs in the current process; it does not provide a background worker. This activity runs no daemon. Scheduler practice is separate: check the provider's scheduled-task availability and limits before configuring a timer, rather than assuming permission to run `schedule:work` continuously.

`MAIL_MAILER=log` deliberately sends **no email**. The activity retains `LOG_LEVEL=debug` so that this transport's messages are visible. Password-reset and verification messages are observable only in protected application logs during this controlled activity. Do not expose logs or reset links publicly. A usable recovery flow for real users requires a configured, tested mail transport and an appropriate logging level.

After editing the new environment, generate the key once and create the empty schema. Run the key-generation command only while the new installation's `APP_KEY` is blank; preserve an existing key:

```bash
php artisan config:clear
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan view:cache
php artisan migrate:status
```

Expected: a generated `APP_KEY` retained in `.env`, successful migrations, and a public storage link. **Do not run `--seed`, `db:seed`, or `migrate:fresh` here.** Register your own activity accounts through Laravel; the Alice/Bob/admin passwords documented for local practice are not deployed accounts.

The app writes covers to `storage/app/public` and private attachments to `storage/app/private`. Both live outside `public/`; only public covers are linked through `public/storage`. Keep this application/storage folder during later deployments. Covers remain public by URL even when the associated entry is a draft; use a private attachment for a file requiring authorization.

### 4. Configure the managed PHP site and HTTPS

In the hosting panel, add/edit a **PHP site** using the free account address. Set the document root to the application's **`public` directory**, not to the repository or Laravel project root:

| Source method       | Document root                                |
| ------------------- | -------------------------------------------- |
| Course demo ZIP     | `/home/ACCOUNT/www/craftsman-journal/public` |
| Your Git repository | `/home/ACCOUNT/www/YOUR-REPO/public`         |

Select the same compatible PHP version checked over SSH. Enable the provider-managed HTTPS certificate and HTTP-to-HTTPS redirect, then verify the certificate in your browser. The managed site serves requests; this activity uses neither a root-level Nginx configuration nor `sudo` nor `php artisan serve`. [Site configuration and SSL](https://help.alwaysdata.com/en/docs/web-hosting/sites/add-a-site/).

Verify `storage` and `bootstrap/cache` are writable by the PHP account. If the page has no styling, links or redirects use `http://`, or sign-in returns **419 Page Expired**, confirm that `.env` contains `TRUSTED_PROXIES=*`, then run `php artisan config:cache` again. Do not solve it by disabling secure cookies.

### 5. Verify the hosted application

These are **acceptance checks for you to perform**, not completed hosting evidence.

1. Open `https://ACCOUNT.alwaysdata.net/up` and `/posts`: expect success and an empty, styled journal rather than fixture entries. View the source of `/login`: the stylesheet link and form action must start with `https://`.
2. Request `/.env` and `/composer.json`: neither should expose file contents. Confirm the database path and private storage are outside the document root.
3. Register a new account with a unique password. Log out and log back in over HTTPS; forms must retain CSRF protection and the session cookie must be secure.
4. Create a draft with a title, body of at least 20 characters, and tags. Anonymous visitors cannot read that draft. Publish it, confirm public visibility, then edit it.
5. Upload a small JPEG/PNG/WebP cover and a PDF/text attachment within the app's limits. The cover URL works; the attachment downloads only through the authorized application route.
6. Register a second ordinary user in a separate browser session. Attempts to edit or download the first user's private entry are denied; no private file is served directly from storage.
7. Replace and remove uploads, then create an entry and files that you will keep for the second-deployment check.
8. Exercise a password-reset request with the log transport using an activity account. Inspect the protected log yourself; an inbox message is not expected.

For failures, inspect `storage/logs/laravel.log` and the provider's site/PHP logs. Check document root, PHP extensions, permissions, environment cache, HTTPS cookies, and storage link before changing application code.

### 6. Deploy again without losing data

Record the retained entry's URL and filenames. Back up the database consistently and back up `.env` plus both upload directories into protected storage or download them securely. A live SQLite database needs a SQLite backup operation (for example the `sqlite3` command's `.backup` when that tool is available), or the provider's supported backup procedure. Copying a busy database file is not a backup rehearsal.

A new SSH session does not remember the earlier shell variables, so set the paths again. Use the line matching your source method:

```bash
journalHome="/home/ACCOUNT"
journalApp="$journalHome/www/craftsman-journal"   # Course demo ZIP
# journalRepo="$journalHome/www/YOUR-REPO"; journalApp="$journalRepo"   # Your Git repository
```

Put the app in maintenance mode:

```bash
cd "$journalApp"
php artisan down
```

For the Git method, fetch and inspect the **exact reviewed revision** before a fast-forward update:

```bash
cd "$journalRepo"
git status --short
git fetch origin
journalCommit=YOUR_REVIEWED_COMMIT_SHA
git show --stat "$journalCommit"
git merge --ff-only "$journalCommit"
cd "$journalApp"
```

Stop if the checkout contains unexpected tracked changes or the update cannot fast-forward. Resolve it deliberately; do not force-push or rewrite published history. For the ZIP method, upload only the changed source files (for example with an SFTP client) while preserving `.env`, `storage`, and the persistent database. Do not delete and re-extract the entire application folder over those files.

Then prepare the update:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
php artisan config:clear
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan view:cache
php artisan up
```

An existing valid storage link may be reported as already present; inspect its target instead of deleting uploaded files. Never generate another key or create another database as part of a normal update. Confirm the old login, retained entry, public cover, and private authorized attachment still work. That persistence check is part of passing the activity. If an update fails, preserve maintenance mode and inspect the failure before reopening traffic. Use the [operations runbook](deployment.md) for backup/restore and later versioned releases.

<a id="lab-b-supabase-postgresql-as-a-database-extension"></a>

## Activity B: Supabase PostgreSQL as a database extension

Keep Activity A's PHP hosting, Laravel authentication, HTTPS, and upload storage. Supabase is the database in this exercise; it does not execute PHP or automatically replace Laravel's authentication or filesystem disks. Use a **new project/database exercise**, not an unplanned switch of an existing installation containing student data.

Supabase Free currently includes a **500 MB database per project**, pauses projects after a week of inactivity, and excludes automatic backups. Its separate storage allowance does not connect to this application's disks by setting a database URL. Check quotas and plan your own backup/export. [Supabase pricing](https://supabase.com/pricing).

### 1. Create an isolated schema before migrations

Create the Supabase project and keep its database password on the server. For this Laravel-only SQL exercise, open the Dashboard's **Data API integration overview** and turn **Enable Data API** off. Do not expose the `laravel` schema through Supabase's Data API. Laravel policies do not apply to direct Supabase REST access, and Laravel migrations do not automatically create Supabase RLS policies. [Disable the Data API and review access controls](https://supabase.com/docs/guides/api/securing-your-api#disable-the-data-api).

Before running `artisan migrate`, use Supabase's SQL Editor to create the schema:

```sql
CREATE SCHEMA laravel AUTHORIZATION postgres;
REVOKE ALL ON SCHEMA laravel FROM PUBLIC, anon, authenticated;
```

This command is for a new schema; if it already exists, inspect its owner and contents rather than dropping it. Keep it unexposed. A production extension should also design a database role with only the privileges the application needs.

In your **activity copy** of `config/database.php`, find the `pgsql` connection and change the existing line:

```php
'search_path' => 'laravel',
```

The supplied demo currently has `'search_path' => 'public'`. Adding an environment variable alone does not change that fixed value. Alternatively, deliberately change the PHP line to `'search_path' => env('DB_SCHEMA', 'public')` and set `DB_SCHEMA=laravel`. The schema must exist before either approach runs migrations. [Supabase's Laravel schema guidance](https://supabase.com/docs/guides/getting-started/quickstarts/laravel).

### 2. Select a connection and require encrypted transport

Enable/check `pdo_pgsql` and `pgsql` for the CLI and the hosted PHP runtime. The demo's `pgsql` configuration already reads `DB_URL` and `DB_SSLMODE`.

From Supabase **Connect**, copy the **Session pooler** connection for an IPv4-only host, using port **5432**. Copy its actual host and `postgres.PROJECT_REF` username; do not construct a host from a region name. Direct connections require compatible IPv6 networking or the provider's IPv4 option. Transaction pooling on port `6543` has prepared-statement and session-state limitations and is not the connection used in this exercise. [Connection methods and strings](https://supabase.com/docs/guides/database/connecting-to-postgres).

Replace these placeholders in the protected environment:

```dotenv
DB_CONNECTION=pgsql
DB_URL="postgresql://postgres.PROJECT_REF:ENCODED_DB_PASSWORD@POOLER_HOST:5432/postgres"
DB_SSLMODE=require
```

Percent-encode reserved characters in the password when forming a URI, including `@`, `:`, `/`, `#`, `?`, and spaces. Keep this URL out of browser bundles, Git, screenshots, and shared logs. `DB_SSLMODE=require` requires encrypted transport; it is not a claim that the server certificate identity is verified. A stricter certificate-verification setup needs the provider's appropriate CA/hostname configuration.

### 3. Migrate and test the chosen engine

Run from the Laravel project with the revised schema configuration and production environment:

```bash
php artisan config:clear
php artisan migrate --force
php artisan config:cache
php artisan migrate:status
```

Check Supabase's `laravel` schema for the migrations, users, posts, and related tables. Register fresh activity users through Laravel's `/register` page. Users belong to `laravel.users` in this exercise; Supabase Auth is a different identity system and is not enabled by this database connection.

Repeat the HTTPS/session, owner authorization, CRUD, upload/download, and second-deployment checks from Activity A. Explicitly test title search with case variations: SQLite and PostgreSQL `LIKE` behavior can differ. The current automated suite uses SQLite in memory; a passing SQLite suite is not PostgreSQL evidence.

A successful migration creates schema in the new database. **It does not transfer records, sessions, or uploads from SQLite.** A real migration between engines needs a planned export/import, ID/relationship validation, and backups. Files still remain on the PHP host under the two Laravel disks unless you implement and test a separate storage integration.

## Optional Render Docker exercise

Render documents PHP/Laravel hosting through Docker, but this demo currently provides **no Dockerfile, Render startup script, or tested Render deployment**. A container extension must build from `examples/craftsman-journal`, install the locked production dependencies, serve `public/` with a production PHP/web-server setup, bind the expected port, load a stable key from the host environment, configure trusted proxies for Render's HTTPS front end (check Render's documentation before trusting `*`), and plan how migrations run. Use Render's sample as a reference, not as an already supplied Journal implementation. [Render's Laravel/Docker guide](https://render.com/docs/deploy-php-laravel-docker).

Render Free web services sleep after **15 minutes without inbound traffic**. Their local filesystem is ephemeral: SQLite databases and uploaded files are lost on redeploy, restart, or spin-down. Free services have no persistent disk or interactive SSH/Dashboard shell, and Free Render Postgres expires after **30 days**. Usage/build/bandwidth limits also apply. [Render Free limits](https://render.com/docs/free).

An external Supabase database can preserve relational data independently of that container, subject to its own limits. It does not preserve covers or private attachments. A suitable persistent file service, disk configuration, authorized download design, and file-cleanup tests are still needed. Do not assess a transient upload as proof that the Journal is durably deployed.

## Optional Netlify frontend and Laravel API exercise

Netlify can host a separate built browser frontend; its documented Functions runtimes are JavaScript/TypeScript and Go, rather than this PHP-FPM Laravel application. The Blade app cannot be deployed by uploading `public/` as static files. Keep Laravel on the PHP host, and let the separate frontend call that host's HTTPS API. Netlify Free currently has a **300-credit monthly allowance**; check the current usage model. [Functions runtimes](https://docs.netlify.com/build/functions/get-started/), [Netlify pricing](https://www.netlify.com/pricing/).

The supplied [static API client](netlify-client/README.md) is a working minimum for this extension: three plain HTML/JS/CSS files, with no frontend build. It implements sign-in, the first page of posts, refresh, and token revocation. Publish that client folder to Netlify with an empty build command; keep Laravel on its PHP host. Follow its README for local and manual/Git deployment. Publish the Netlify project and verify the URL in a signed-out browser; new projects on current credit-based plans can start private. A React/Vue SPA is a later extension using the same API contract. The existing API uses Sanctum **Bearer tokens**. Use the following deliberate activity strategy:

1. Register accounts through the hosted Laravel `/register` page; this demo has no API registration endpoint.
2. Submit credentials from a frontend sign-in form to `POST /api/tokens` with `email`, `password`, and `device_name`. A successful response is **201** and contains `token`.
3. Keep that token only in the browser application's memory for this exercise. Send `Authorization: Bearer TOKEN` and `Accept: application/json` on API calls. Do not hardcode credentials/tokens in source or persist tokens in `localStorage`; reloading the frontend requires sign-in again.
4. Read `GET /api/posts` as a paginated object with entries in `data`. Handle HTTP errors before trying to display entries.
5. Revoke with `DELETE /api/tokens/current` at sign-out. Success is **204**, with no JSON body to parse; clear the in-memory token.
6. Use another ordinary user's session/token to test denial on a resource they do not own. CORS does not replace authentication or ownership policies.

Laravel 13 already includes `HandleCors` in its global middleware. Publish its configuration in the **frontend activity copy**:

```bash
php artisan config:publish cors
```

In `config/cors.php`, use explicit origins and API paths, replacing the project domain with the actual Netlify URL:

```php
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['HEAD', 'GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => [
        'https://YOUR-PROJECT.netlify.app',
        'http://localhost:5173',
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Authorization', 'Accept', 'Content-Type'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
```

This Bearer exercise uses no cross-origin session cookies, so requests do not use `credentials: 'include'`. Clear/rebuild the Laravel configuration cache after editing. Check the browser's preflight request and the exact response origin; do not add duplicate CORS middleware or an obsolete CORS package. [Laravel CORS configuration](https://laravel.com/docs/13.x/routing#cors).

Sanctum's cookie-based first-party SPA authentication is a separate design with stateful middleware, CSRF initialization, credentialed CORS, and appropriate shared top-level domains. Arbitrary `netlify.app` and `alwaysdata.net` origins do not automatically satisfy that setup. Do not mix the two strategies. A production frontend also needs a deliberate token/session security review beyond this memory-only activity. [Sanctum SPA authentication](https://laravel.com/docs/13.x/sanctum#spa-authentication).

## Evidence to submit

Submit the selected provider/plan and limits, reviewed commit, actual Laravel project/document-root paths, PHP/extensions, sanitized environment **names** without secret values, migration status, and the results of the HTTPS/auth/CRUD/file-policy checks. Include evidence that the second deployment retained the same entry and files. For Activity B, include the isolated schema and PostgreSQL-specific search result.

Record what you actually executed and any unresolved limits. Successful local tests or this written guide alone are not hosting evidence. Keep passwords, application keys, tokens, database URLs, reset links, and private user content out of the submission.
