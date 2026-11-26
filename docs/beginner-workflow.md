# Beginner lesson workflow

Use **Laragon + Visual Studio Code + PowerShell** for the Windows classroom path. Start with Lesson 1 on the course website: it teaches installing the tools, extracting this ZIP, opening Laragon, launching VS Code with the selected PHP environment, installing packages, preparing SQLite, and seeing the first page. You do not need to complete a separate Toolkit chapter before that walkthrough.

## The two programs and two terminals

The course website displays the notes. Craftsman Journal is the separate Laravel application you run and edit. Open both in different browser tabs.

1. Open Laragon and select PHP 8.3–8.5.
2. Save and close all VS Code windows, then choose **Menu > Laragon > Terminal**. If the terminal uses CMD, enter `powershell -NoProfile`.
3. In Laragon's PowerShell terminal, open your existing project:

```powershell
Set-Location 'C:\laragon\www\craftsman-journal'
code .
```

4. In VS Code select **Terminal > New Terminal**, using PowerShell. Check that you opened the Laravel root:

```powershell
Test-Path -LiteralPath artisan
Get-Command php
php -v
```

Expect `True`, a Laragon PHP path, and a compatible PHP version. Follow the README's first-installation instructions only if this copy has not been installed yet.

5. Start the server in **Terminal 1** and leave it running:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

6. Open `http://127.0.0.1:8000/posts` in your browser. Expect the Journal's “Small discoveries. Lasting progress.” heading and “Latest entries”. If the server prints another port, use that port consistently.
7. Click **+** in VS Code's terminal panel to create **Terminal 2**, also PowerShell. Check `Test-Path artisan` there. Use this terminal for Artisan commands and tests. Do not paste those commands into the busy server terminal.
8. Open the file named in your lesson, edit, press **Ctrl+S**, and refresh the browser. Ordinary PHP/Blade edits load on the next request. Stop the server with **Ctrl+C** when ending your session.

Reopening the project does not require another download, a new key, reinstallation, or reseeding. Keep your existing `.env` and SQLite data. Never use `migrate:fresh` as a normal lesson-start command.

## What you run in each lesson

Follow the numbered activity at the start of each lesson before reading its reference explanations. The website contains the complete copyable code and expected outputs.

| Lesson | Your visible result | Where the exercise runs |
| --- | --- | --- |
| 1 | Your greeting changes when you edit and refresh. | Add `/lab/hello/{name?}` to `routes/web.php`; open `/lab/hello/Alice`. |
| 2 | JSON list and detail work immediately; missing IDs return 404. | Create `LabPageController`; add two `/lab/posts` routes. No view is required yet. |
| 3 | The same URLs now show HTML pages and links. | Create `resources/views/lab/layout.blade.php`, `index.blade.php`, and `show.blade.php`; update only the activity controller. |
| 4 | A short body shows a server error; valid input shows a temporary preview. | Create `LabFormController` and `lab/form.blade.php`; add `/lab/forms`. This activity deliberately uses `novalidate`. |
| 5 | Terminal shows SQLite tables; browser reports the new summary column. | Add one new summary migration and a read-only `/lab/database` route. Preserve existing records. |
| 6 | Your entry survives refresh, changes after editing, then disappears after deletion. | Use Journal's existing login and create/edit/delete forms. Delete only your new practice entry. |
| 7 | Two entries share a tag; removing it from one leaves it on the other. | Use existing Journal forms and inspect its relationships. |
| 8 | Registration, failed/successful login, logout, and password reset work. | Use existing authentication pages and the local mail log. |
| 9 | Alice can open her own draft; Bob receives 403. | Create a new ownership experiment and switch accounts. |
| 10 | A cover is visible; a private attachment downloads only with permission. | Create your own PNG/text files and use the existing upload form. |
| 11 | API-created data appears in both PowerShell and the browser. | Run token-authenticated API requests in Terminal 2; delete only the response ID you created. |
| 12 | Search changes the results; a Blade placeholder edit changes the page. | Use the existing Journal. Separate Livewire/React applications are optional extensions. |
| 13 | Your feature test passes, deliberately fails, then passes after restoring its assertion. | Add `tests/Feature/BeginnerPageTest.php`; use the supplied in-memory test configuration. |
| 14 | A queued summary is processed and appears in the local mail log. | Use the database queue/log mailer first; then follow the free-first hosting guide. |

Lessons 2–4 are sequential: retain your activity files and complete the preceding lesson before continuing. The completed Journal features used in later lessons are supplied from the beginning; authentication is explained in Lesson 8. You do not rebuild or replace a working controller with simplified theory excerpts.

## Copy code into the right place

- A complete new PHP file includes one opening `<?php` tag. A route appended to `routes/web.php` does not include another tag.
- Imports belong with the existing `use` statements. Add each import once. The Journal already imports the `Route` facade.
- Practice views belong in `resources/views/lab`. Do not replace Journal's `resources/views/posts` files with small activity templates.
- PowerShell commands belong at a PowerShell prompt. PHP expressions labelled “Inside Tinker” belong after running `php artisan tinker`; type `exit;` to return to PowerShell.
- If a scaffold file or migration already exists from your earlier practice, review it instead of generating duplicates. A summary column is added once.
- Local seeded accounts use `alice@example.test`, `bob@example.test`, and `admin@example.test`, with password `password`. These are learning fixtures only.

Before publishing your own app, remove local `/lab` routes, their imports, and their unused activity controllers/views from the deployment copy. Keep valid migration history, remove fixture accounts from production, and follow [the student hosting guide](student-hosting.md). Logs, reset links, tokens, `.env`, and the database stay out of Git and assessment screenshots.
