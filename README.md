# Craftsman Journal — completed student walkthrough

This repository is the Craftsman Journal **after following all fourteen Laravel lessons**
of the course exactly as written, on Windows with Laragon (PHP 8.3), Composer and
PowerShell. It starts from the course's downloadable source and adds every lesson
activity plus the practice exercises that change code. Use it to compare your own
work, not to skip the lessons.

| Lesson | What was added | Where |
| --- | --- | --- |
| 1 | `/lab/hello/{name?}` and `/lab/about` JSON routes | `routes/web.php` |
| 2 | `LabPageController` with fixture entries and a summary endpoint | `app/Http/Controllers/LabPageController.php` |
| 3 | Blade layout, footer partial, list and detail pages | `resources/views/lab/` |
| 4 | Validation activity form with an optional summary | `LabFormController`, `lab/form.blade.php` |
| 5 | `posts.summary` column migration and `/lab/database` | `database/migrations/`, `routes/web.php` |
| 6 | Status filter for the entry list (practice branch) | `PostController@index`, `StatusFilterTest` |
| 7 | Published entry count per author without extra queries | `PostController@index`, `AuthorPostCountTest` |
| 8–11 | Browser and API activities on the supplied code (no new code) | `docs/lab-notes.md` |
| 12 | Fixed-data Blade title search | `/lab/search`, `lab/search.blade.php` |
| 13 | First feature test and two regression tests | `tests/Feature/` |
| 14 | Local queue and scheduler rehearsal (no new code) | `docs/lab-notes.md` |

Each lesson is its own commit, so `git log` reads as the course in order. Written
answers for the practice tasks are in [docs/lab-notes.md](docs/lab-notes.md).

### Run it

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item database/database.sqlite -ItemType File
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

Open http://127.0.0.1:8000/posts. Sample accounts: `alice@example.test`,
`bob@example.test` and `admin@example.test`, all with the password `password`
(local sample data only). Run the 30 feature tests with `php artisan test`.

---

Original project notes:

## Craftsman Journal

A runnable Laravel 13 learning application for the English-only Craftsman Hub course. The course website is a separate React application; this directory is the Laravel project taught in Lessons 1–14.

This is a complete reference application, not fourteen historical snapshots. Explore its seed data, inspect each lesson's source files, and add isolated exercises under /lab. Authentication is included from the beginning so every entry has a real owner; Lesson 8 explains it.

Start with Lesson 1's full Laragon + VS Code walkthrough on the course website. Each lesson now begins with instructions to reopen the project, a numbered runnable activity, and expected browser or terminal output. The [beginner workflow guide](docs/beginner-workflow.md) explains the lesson sequence, two-terminal routine, and which files you create yourself. The ZIP supplies the finished Journal; `/lab` exercises are added by the learner as the lessons teach them.

## Requirements

- PHP 8.3–8.5 and Composer 2.
- Laravel-required PHP extensions, including PDO, mbstring, fileinfo, XML/DOM, and the standard framework requirements.
- pdo_sqlite and sqlite3 for the default SQLite database.
- GD for the fake-image upload test.

Node/npm is unnecessary for the core Journal, which serves public/journal.css directly. Alternative frontend activities use separate applications and their own dependencies.

## Windows classroom: Laragon + Visual Studio Code

Use Laragon for PHP and local services, and Visual Studio Code (VS Code) for editing and the integrated terminal. SQLite is the first database, so MySQL, Herd, and Docker are not required for this starting exercise. Install VS Code with its PATH option, then restart Laragon's terminal after installation.

1. Select PHP 8.3–8.5 in Laragon. Close all existing VS Code windows so the editor can inherit the chosen tools from a new process.
2. Extract the demo into `C:\laragon\www\craftsman-journal`. If you cloned the course repository instead, the Laravel app is its `examples\craftsman-journal` subdirectory; the repository root is the React course website.
3. Open **Menu > Laragon > Terminal**. Its default shell may be CMD; enter `powershell -NoProfile` before using the PowerShell commands below.
4. Open the Laravel folder in VS Code:

```powershell
# Extracted demo; adjust this path if Laragon is installed elsewhere.
Set-Location 'C:\laragon\www\craftsman-journal'
# Course repository instead: use the following path, not the line above.
# Set-Location 'C:\laragon\www\laravel-craftsman-hub\examples\craftsman-journal'
code .
```

In VS Code, choose **Terminal > New Terminal** and select **PowerShell** from the terminal profile menu. Run these checks there, even if PHP works in Laragon's own terminal:

```powershell
Get-Location
Test-Path artisan
Get-Command php, composer | Select-Object Name, Source
php -v
composer --version
php --ini
php -m
php -r "echo (extension_loaded('pdo_sqlite') && extension_loaded('sqlite3') ? 'SQLite ready' : 'SQLite missing'), PHP_EOL;"
php -r "echo (extension_loaded('gd') ? 'GD ready' : 'GD missing'), PHP_EOL;"
```

`Test-Path artisan` must return `True`; PHP must report 8.3–8.5 and Composer must report version 2. Check that the loaded modules include the framework requirements, and the last two commands report `SQLite ready` and `GD ready`. GD is needed by the fake-image upload test. Use `php --ini` to locate the CLI configuration before enabling a missing extension, then recheck `php -m` and the readiness commands.

If the integrated terminal resolves a different PHP or cannot find Composer, close VS Code and reopen it with `code .` from Laragon's terminal. An alternative is **Menu > Tools > Path > Add Laragon to Path**, followed by fully restarting VS Code and its terminals; repeat `Get-Command` rather than assuming the PATH changed. If `code` is missing, check the VS Code installer PATH option and reopen the terminal, or use **File > Open Folder** and resolve the tool paths before continuing.

## PowerShell first installation

Run inside the Laravel folder after the checks above. The following steps target a fresh local learning copy:

```powershell
composer install
composer check-platform-reqs

# Copy and generate a key only when there is no existing environment file.
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
if (-not (Test-Path database/database.sqlite)) {
    New-Item database/database.sqlite -ItemType File
}
```

Confirm `.env` uses `DB_CONNECTION=sqlite` and `APP_URL=http://127.0.0.1:8000`, the address you will open in the browser. Laravel builds cover-image links from `APP_URL`, so change it if you use another address or port. The example leaves `DB_DATABASE` unset so Laravel uses `database/database.sqlite`. Keep any existing environment file and working `APP_KEY`; if a genuinely new copy already has a blank `APP_KEY`, generate it once before migrating. Never replace an existing project's database configuration just to follow this demo.

```powershell
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

Keep the server terminal open and visit [http://127.0.0.1:8000](http://127.0.0.1:8000). Stop it with Ctrl+C. Configure your terminal PATH so php reports a compatible version. If PowerShell blocks a Composer script shim, use composer.bat or call its composer.phar with your explicit PHP executable.

On later starts, open the same folder and run `php artisan serve --host=127.0.0.1 --port=8000`; open a second terminal for Artisan or tests. Run `composer install` after dependency changes and `php artisan migrate` when new migrations arrive. Do not regenerate the key or reseed on every start.

### Optional Laragon services after the first run

For a `.test` address, start Laragon's web server and configure the virtual host document root to this application's `public` directory. A standalone `C:\laragon\www\craftsman-journal` folder can use `http://craftsman-journal.test`; a demo nested inside the course repository needs its own virtual host targeting `examples\craftsman-journal\public`. Never expose the Laravel root or the React repository root as the Laravel document root. Update `APP_URL` to the chosen address and run `php artisan config:clear`. Server PHP and CLI PHP need compatible versions and extensions; `artisan serve` avoids this configuration during the first lessons.

Teach MySQL as a later database exercise: start Laragon's MySQL service, create a separate learning database, and configure `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` using that installation's actual credentials. Enable `pdo_mysql`, run `php artisan config:clear`, then migrate the new database. SQLite records do not transfer automatically; use the demo seeder only for the disposable learning database.

## Bash setup

Run inside the extracted application directory, or examples/craftsman-journal in the course repository:

```bash
php -v
composer --version
php --ini
php -m
composer install
test -f .env || cp .env.example .env
# Generate a key only for a new installation:
php artisan key:generate
test -f database/database.sqlite || touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

Environment copying and key generation are first-installation steps. Do not regenerate a working key at every start. The development seeder restores known sample accounts/entries; run it only in a local learning database. migrate:fresh deletes all tables and is not a normal recovery command.

## Synthetic local accounts

All sample identities and journal text are synthetic:

| Account              | Email              | Password | Browser permissions                 |
| -------------------- | ------------------ | -------- | ----------------------------------- |
| Alice Morgan         | alice@example.test | password | Own entries and drafts              |
| Bob Chen             | bob@example.test   | password | Own entries and drafts              |
| Course Administrator | admin@example.test | password | Browser moderation through policies |

The seed creates six published entries and Alice's private draft. Anonymous readers see published entries only. Alice sees her draft; Bob cannot read/edit/delete/download it. The administrator can moderate browser entries. Every API token remains scoped to its owner's entries, including administrator tokens.

Never deploy these accounts, copy the local database into production, or run the seeder there. The seeder refuses the production environment.

## Explore the features

1. Browse the published list and search by title.
2. Log in as Alice and create a draft with title, body of at least 20 characters, and optional comma-separated tags.
3. Edit and publish it; confirm an anonymous browser can read it.
4. Use Bob in a separate session to verify ownership enforcement.
5. Upload a public cover (JPEG/PNG/WebP, up to 2 MB) and private attachment (PDF/text, up to 5 MB).
6. Replace/remove the files and observe cleanup.
7. Log out through the POST form.

Covers are on the public disk and accessible to anyone who has their URL, even for a draft. Private attachments use the local disk and an owner/admin download policy. Entry bodies are escaped plain text.

The server controls ownership, unique slug, file paths, and publication time. An API can omit status to create a draft; provided status must be draft or published. Browser/API writes share app/Services/PostWriter.php.

Registration, login, logout, password resets, and email verification are included. Local mail uses the log transport: inspect storage/logs/laravel.log for reset/verification messages. Post mutations require login; requiring verified email is an optional middleware extension.

## API practice

With the server running, use a second PowerShell terminal:

```powershell
$journalBase = 'http://127.0.0.1:8000'
$journalCredentials = @{
    email = 'alice@example.test'
    password = 'password'
    device_name = 'README practice'
} | ConvertTo-Json
$journalTokenResponse = Invoke-RestMethod -Method Post -Uri "$journalBase/api/tokens" -ContentType 'application/json' -Headers @{ Accept = 'application/json' } -Body $journalCredentials
$journalHeaders = @{
    Accept = 'application/json'
    Authorization = "Bearer $($journalTokenResponse.token)"
}
$journalPosts = Invoke-RestMethod -Uri "$journalBase/api/posts" -Headers $journalHeaders
$journalPosts.data | Select-Object id, title, status
Invoke-RestMethod -Method Delete -Uri "$journalBase/api/tokens/current" -Headers $journalHeaders
```

Issuance returns 201 with token, token_type, and expires_at. Tokens last seven days, have posts:read/posts:write abilities, and are returned in plaintext only once. Requests using the revoked token return 401. Keep tokens/passwords out of commits and screenshots.

Endpoints: GET/POST /api/posts and GET/PUT/PATCH/DELETE /api/posts/{id}. Creation returns 201, updates 200, deletion/revocation 204. Pagination includes data, links, meta. Invalid fields return 422; invalid authentication 401; missing abilities or another owner's record 403; a post ID that does not exist 404; rate limits 429.

## Tests, queues, and mail

```powershell
php artisan config:clear
php artisan test
php artisan test --filter=JournalTest
php vendor/bin/pint --test

# Queue a logged-mail summary for an existing local user:
php artisan journal:summary --user=1
php artisan queue:work --once --tries=3 --timeout=60
php artisan queue:failed
php artisan schedule:list
```

Verified on 3 October 2026: the full suite passes **19 tests and 111 assertions**. Tests isolate SQLite in memory and fake files/mail/notifications. They cover validation, ownership, draft visibility, policies, uploads/cleanup, API tokens, authentication, reset/verification, rendered pages, and queued mail. Browser rendering and real local log-mail worker behavior were verified separately.

The summary schedule runs Monday at 08:00 in the application timezone, UTC by default. schedule:work is a local timer convenience. A deployed app needs a supervised worker and a production scheduler timer.

## Course source map

| Lessons | Milestone                    | Main files                                                                                                                                     |
| ------- | ---------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- |
| L1–L3   | Setup, routes, Blade         | bootstrap/app.php, routes/web.php, resources/views                                                                                             |
| L4–L6   | Validation, migrations, CRUD | app/Http/Requests, database/migrations, Post.php, PostWriter.php                                                                               |
| L7      | Authors, tags, eager loading | User.php, Post.php, Tag.php, pivot migration                                                                                                   |
| L8–L9   | Sessions and ownership       | AuthController.php, resources/views/auth, PostPolicy.php                                                                                       |
| L10     | Public/private files         | PostWriter.php, PostController.php, config/filesystems.php                                                                                     |
| L11     | Sanctum API                  | routes/api.php, app/Http/Controllers/Api, PostResource.php                                                                                     |
| L12     | Frontend comparison          | Blade search and [isolated complete activities](docs/frontend-labs.md)                                                                         |
| L13     | Tests and CI                 | tests/Feature/JournalTest.php, phpunit.xml, .github/workflows/tests.yml                                                                        |
| L14     | Hosting and operations       | [Student hosting](docs/student-hosting.md), [API client](docs/netlify-client/README.md), SendJournalSummary.php, [runbook](docs/deployment.md) |

The lesson /lab routes are learner-added; they are not already in the reference demo. Livewire/Inertia dependencies are not preinstalled here. Follow the [frontend activity guide](docs/frontend-labs.md) in separate applications.

## Download and reproducibility

The source download includes composer.lock, docs, tests, CI template, and writable-directory .gitignore sentinels. It excludes vendor, node_modules, real .env files, SQLite databases, uploads, generated cache/logs, public storage links, and Git metadata.

To rebuild the ZIP from the containing course repository root, use PHP 8.3+ with ZipArchive:

```powershell
php scripts/package-demo.php
# Explicit Laragon binary if PATH selects another PHP:
& 'C:\laragon\bin\php\php-8.3.3-nts-Win32-vs16-x64\php.exe' scripts/package-demo.php
```

The script validates required source and locked dependencies, blank example-environment secrets, common credential formats, and byte-for-byte ZIP contents. It reports file count, size, and SHA-256. It does not install packages or publish a site.

The containing repository's root .github/workflows/tests.yml runs the nested demo. This app's own workflow becomes active when extracted into a standalone repository.

## Troubleshooting

| Symptom                        | Check                                                         |
| ------------------------------ | ------------------------------------------------------------- |
| Artisan not found              | Enter the Laravel directory, not the React course website     |
| Wrong PHP                      | Check Get-Command php / which php and use a compatible binary |
| SQLite driver/database missing | Enable pdo_sqlite/sqlite3 and create database/database.sqlite |
| 419 on forms                   | Preserve CSRF, session storage, cookies, and matching host    |
| 403 on another user's post     | Expected ownership policy; use the correct local account      |
| Cover URL missing              | Check storage:link and its public disk target                 |
| Cover image broken             | Make APP_URL match the browser address and port, then run php artisan config:clear |
| No email arrives locally       | Expected log transport; inspect storage/logs/laravel.log      |
| Pending summary job            | Run a worker on the configured database connection            |

Start with [student-hosting.md](docs/student-hosting.md) for free PHP hosting, persistent SQLite/uploads, Supabase PostgreSQL, and a separately hosted Netlify frontend. Continue with [deployment.md](docs/deployment.md) for advanced release layouts, workers, scheduling, backups, and recovery. No remote hosting deployment has been performed as part of this course update.

Official references: [Laravel 13](https://laravel.com/docs/13.x), [Sanctum](https://laravel.com/docs/13.x/sanctum), [deployment](https://laravel.com/docs/13.x/deployment).

Windows setup references: [Laragon terminal](https://laragon.org/docs/terminal), [Laragon PATH integration](https://laragon.org/docs/isolated), [VS Code Windows installation](https://code.visualstudio.com/docs/setup/windows), [integrated terminal](https://code.visualstudio.com/docs/terminal/getting-started).
