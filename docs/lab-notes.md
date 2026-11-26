# Lab notes

Written answers for the lesson practice tasks. Code changes are in the
commit for each lesson.

## Lesson 5: the summary migration

- `2026_11_26_100946_add_summary_to_posts_table` ran once in batch 2;
  `php artisan migrate:status` lists it a single time and
  `php artisan db:table posts` shows `summary varchar, nullable`.
- The seven existing posts kept their data: the migration only adds a
  nullable column, so every old row simply has `summary = null`.
- `down()` drops the column, which deletes every stored summary with it.
  Rollback is only safe in a disposable copy, never on the working
  database.
- To make `summary` a real Journal feature you would also change:
  `app/Models/Post.php` (`$fillable`), `StorePostRequest` and
  `UpdatePostRequest` (a `nullable|string|max:280` rule),
  `resources/views/posts/_form.blade.php` (the field, `old()` and
  `@error`), `posts/show.blade.php` (display it escaped), and a feature
  test.

## Lesson 6: status filter (practice branch)

`/posts?status=draft|published` is validated (anything else is rejected)
and applied after the visibility rules, so guests never see drafts. The
filter sits beside search and both survive pagination.
`tests/Feature/StatusFilterTest.php` proves all four behaviours; the
title-edit and invalid-body criteria are covered by `JournalTest`.

## Lesson 7: author post counts

The list eager-loads each author with `withCount()` limited to published
entries, so a private draft count is never revealed and adding authors
adds no queries (`tests/Feature/AuthorPostCountTest.php`). In the browser
activity, `Laravel, Learning, laravel` became two tags, and removing tags
from entry A never touched entry B.

## Lesson 8: authentication checks

- A registered password is stored as a 60-character bcrypt hash.
- A wrong password shows one generic message and never refills the field.
- Logout is a POST; afterwards `/posts/create` redirects to `/login`.
- A reset link works once; reusing it shows "This password reset token
  is invalid."
- Registration cannot set `is_admin`.

## Lesson 9: Bob against Alice's draft

Bob's read, edit, update, delete and attachment requests all returned
403 and the draft was unchanged. After publishing, guests could read it
but Bob still could not edit it. The admin account could open and edit
another author's entry.

## Lesson 10: uploads

Covers land in `storage/app/public/covers` with generated names and are
reachable through the `public/storage` link; attachments land in
`storage/app/private/attachments` and only the owner can download them.
A text file named `.png` and an image over 2 MB were rejected. Removing,
replacing and deleting all cleaned up the stored files.

## Lesson 11: API status codes

| Request | Status |
| --- | --- |
| No token | 401 |
| Bob reads Alice's post | 403 |
| Invalid body (nothing saved) | 422 |
| Create | 201 |
| Delete | 204 |
| Revoked token | 401 |

## Lesson 13: regression tests

`tests/Feature/RegressionTest.php` fails if the visibility group is
removed from the search query, and proves only the owner can download a
private attachment, using faked storage and factory records. Still needs
a browser check: the page layout, the file chooser and image preview,
keyboard focus, and that the search form keeps its value after submit.

## Lesson 14: local operations rehearsal

The guard printed `local` / `database` / `log`. `journal:summary` queued
one job for Alice, a bounded `queue:work` ran `SendJournalSummary` once
with no failed jobs, and `laravel.log` holds the message to
`alice@example.test` ("Hello Alice Morgan", 6 entries). `schedule:list`
shows `journal:summary` every Monday at 08:00 UTC. Publishing on free
hosting (Activity A) needs a hosting account and is not part of this
repository.
