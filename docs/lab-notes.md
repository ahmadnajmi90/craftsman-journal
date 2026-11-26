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
