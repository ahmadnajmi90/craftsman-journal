<a id="craftsman-journal-frontend-labs"></a>

# Craftsman Journal frontend activities

These learner-built activities compare the same title-search feature in Blade, Livewire 4, and Inertia 3 with React. The reference Journal itself uses Blade. Livewire and React activities belong to separate applications; their dependencies are not installed in the reference demo. This document reproduces Lesson 12's complete worked examples. Run the reference app using its README before starting.

## Choose a frontend by the interaction you need

> **Starting point** Complete L11. The reference Journal uses Blade; it does not have Livewire or Inertia installed. This lesson supplies complete, small **title-search activities** with three fixed entries. Build the alternative activities in separate applications, preserving the working Journal.

Blade returns rendered HTML on each request. Livewire renders Blade components and synchronizes state through server requests. Inertia keeps Laravel routes/controllers while React, Vue, or Svelte renders pages from server-supplied props. It does not require you to duplicate every browser route as an API.

_Figure: The backend remains responsible for validation and permission checks across all three rendering approaches._ (Available in the course lesson.)

| Approach          | Useful starting point                                 | Interaction model                             |
| ----------------- | ----------------------------------------------------- | --------------------------------------------- |
| Blade             | Content pages and conventional forms                  | GET/POST navigation and server-rendered HTML  |
| Livewire 4        | PHP-led interactive forms and filters                 | Reactive state synchronizes to PHP components |
| Inertia 3 + React | Rich browser components and a JavaScript-skilled team | Laravel responds with page props for React    |

<a id="lab-a-complete-blade-title-search"></a>

## Activity A: complete Blade title search

Add this independent route to the Journal's `routes/web.php`. It intentionally searches public fixtures rather than the private database:

```php
use Illuminate\Http\Request;
use Illuminate\Support\Str;

Route::get('/lab/search', function (Request $request) {
    $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
    $q = trim($data['q'] ?? '');
    $posts = collect([
        ['id' => 1, 'title' => 'Learning Laravel'],
        ['id' => 2, 'title' => 'Testing a journal'],
        ['id' => 3, 'title' => 'Laravel relationships'],
    ])->filter(fn ($post) => $q === '' || Str::contains(Str::lower($post['title']), Str::lower($q)));
    return view('lab.search', compact('q', 'posts'));
})->name('lab.search');
```

`resources/views/lab/search.blade.php`:

```blade
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Blade search activity</title></head>
<body>
    <main>
        <h1>Journal title search</h1>
        <form method="GET" action="{{ route('lab.search') }}">
            <label for="q">Search titles</label>
            <input id="q" name="q" maxlength="100" value="{{ $q }}">
            <button type="submit">Search</button>
            <a href="{{ route('lab.search') }}">Clear</a>
        </form>
        @error('q') <p role="alert">{{ $message }}</p> @enderror
        <p role="status">{{ $posts->count() }} results</p>
        <ul>
            @forelse ($posts as $post)
                <li>{{ $post['title'] }}</li>
            @empty
                <li>No matching entries.</li>
            @endforelse
        </ul>
    </main>
</body>
</html>
```

Visit `/lab/search`; search “Laravel” and expect two results. Search “unknown” and expect an empty state. The query is shareable in the URL and works without JavaScript. Compare this fixture activity with the real Journal index's scoped, paginated database search.

<a id="lab-b-complete-livewire-4-title-search"></a>

## Activity B: complete Livewire 4 title search

Run from a parent directory outside the Journal. Use a separate port if both servers run:

```powershell
composer create-project laravel/laravel journal-livewire "13.*"
Set-Location journal-livewire
composer require livewire/livewire "4.*"
php artisan livewire:layout
php artisan make:livewire pages::journal-search
```

Replace the generated `resources/views/layouts/app.blade.php` with this standalone layout. It deliberately uses no Vite assets:

```blade
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Livewire search activity</title>
    @livewireStyles
</head>
<body>
    <main>{{ $slot }}</main>
    @livewireScripts
</body>
</html>
```

Replace the generated single-file component at `resources/views/pages/⚡journal-search.blade.php` (use the exact path Artisan reports):

```php
<?php
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public string $q = '';

    public function updatedQ(): void
    {
        $this->validate(['q' => ['string', 'max:100']]);
    }

    #[Computed]
    public function posts(): Collection
    {
        return collect([
            ['id' => 1, 'title' => 'Learning Laravel'],
            ['id' => 2, 'title' => 'Testing a journal'],
            ['id' => 3, 'title' => 'Laravel relationships'],
        ])->filter(fn ($post) => trim($this->q) === '' || Str::contains(
            Str::lower($post['title']), Str::lower(trim($this->q))
        ));
    }
};
?>
<div>
    <h1>Journal title search</h1>
    <label for="q">Search titles</label>
    <input id="q" maxlength="100" wire:model.live.debounce.300ms="q">
    <button type="button" wire:click="$set('q', '')">Clear</button>
    @error('q') <p role="alert">{{ $message }}</p> @enderror
    <p wire:loading role="status">Searching…</p>
    <p wire:loading.remove role="status">{{ $this->posts->count() }} results</p>
    <ul>
        @forelse ($this->posts as $post)
            <li wire:key="post-{{ $post['id'] }}">{{ $post['title'] }}</li>
        @empty
            <li>No matching entries.</li>
        @endforelse
    </ul>
</div>
```

Add the route to this new app's `routes/web.php`:

```php
Route::livewire('/lab/search', 'pages::journal-search')->name('lab.search');
```

```powershell
php artisan serve --port=8001
```

Visit `http://127.0.0.1:8001/lab/search`. Typing “Laravel” produces two results after the debounce/request; Clear restores all three. Livewire requests still need server authorization when converted to real private-post queries. Public component properties are client-controllable.

<a id="lab-c-complete-inertia-3--react-title-search"></a>

## Activity C: complete Inertia 3 + React title search

Create an official starter kit, choosing **React**, Laravel's built-in authentication, and SQLite in the interactive installer. The starter kit supplies Inertia middleware, page resolution, CSRF integration, Vite configuration, and authentication.

```powershell
# Vite needs a current Node LTS; expect v24.x (see T6).
node --version
composer global require laravel/installer
laravel new journal-react
Set-Location journal-react
npm.cmd install
php artisan migrate
npm.cmd run build
# Keep this process running for the activity:
php artisan serve --host=127.0.0.1 --port=8002
```

If PowerShell says `laravel` is not recognized, Composer's global tool folder is not on PATH: run `composer global config bin-dir --absolute`, add the printed folder to your user PATH, and open a new terminal from Laragon before repeating `laravel new`.

This extension uses port 8002 so your Journal can stay on 8000. Rebuild with `npm.cmd run build` after changing its React page, or use `npm.cmd run dev` in a second terminal for live asset updates. Add the following route/imports to the new application's `routes/web.php`, adding each import only if it is missing:

```php
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

Route::get('/lab/search', function (Request $request) {
    $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
    $q = trim($data['q'] ?? '');
    $posts = collect([
        ['id' => 1, 'title' => 'Learning Laravel'],
        ['id' => 2, 'title' => 'Testing a journal'],
        ['id' => 3, 'title' => 'Laravel relationships'],
    ])->filter(fn ($post) => $q === '' || Str::contains(Str::lower($post['title']), Str::lower($q)))
        ->values()->all();

    return Inertia::render('journal-search', ['q' => $q, 'posts' => $posts]);
})->name('lab.search');
```

Create `resources/js/pages/journal-search.tsx`. This is the complete page. The starter kit's `resources/js/app.tsx` wraps every page except `welcome`, `auth/*` and `settings/*` in its sidebar `AppLayout`, so your search appears inside the app shell, and the layout already supplies the page's `<main>`. The kit's Tailwind reset also removes the browser's default input and button borders, so the page uses the kit's own `Input`, `Button` and `Label` components; plain `<input>` and `<button>` tags would work but look like unboxed text.

```tsx
import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Post = { id: number; title: string };
export default function JournalSearch({
    q,
    posts,
}: {
    q: string;
    posts: Post[];
}) {
    const form = useForm({ q });
    function search(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.get('/lab/search', { preserveState: true, preserveScroll: true });
    }
    function clear() {
        form.setData('q', '');
        router.get('/lab/search', {}, { preserveState: false });
    }
    return (
        <div className="flex max-w-xl flex-col gap-4 p-4">
            <Head title="Inertia search activity" />
            <h1 className="text-xl font-semibold">Journal title search</h1>
            <form onSubmit={search} className="flex flex-wrap items-end gap-2">
                <div className="grid flex-1 gap-2">
                    <Label htmlFor="q">Search titles</Label>
                    <Input
                        id="q"
                        maxLength={100}
                        value={form.data.q}
                        onChange={(event) =>
                            form.setData('q', event.target.value)
                        }
                    />
                </div>
                <Button disabled={form.processing}>Search</Button>
                <Button type="button" variant="outline" onClick={clear}>
                    Clear
                </Button>
                {form.errors.q && (
                    <p role="alert" className="w-full text-sm text-red-600">
                        {form.errors.q}
                    </p>
                )}
            </form>
            <p role="status" className="text-sm text-muted-foreground">
                {form.processing ? 'Searching…' : posts.length + ' results'}
            </p>
            <ul className="list-disc pl-6">
                {posts.length ? (
                    posts.map((post) => <li key={post.id}>{post.title}</li>)
                ) : (
                    <li>No matching entries.</li>
                )}
            </ul>
        </div>
    );
}
```

```powershell
npm.cmd run build
# Optional checks that ship with the starter kit:
npm.cmd run types:check
npm.cmd run check
```

Visit `http://127.0.0.1:8002/lab/search` and run the same searches. Inertia sends page props rather than a public API resource; every prop is visible to the browser. Send only authorized data. Validation follows Laravel redirects and the Inertia error props, unlike the standalone JSON API's 422 contract.

### Choose another official starter kit

Use `laravel new journal-livewire-kit` and select Livewire for a full auth scaffold, or select Vue/Svelte in another new app. Their current conventions differ; consult the generated source and matching docs. The single-file Livewire activity above is a separate bare application exercise, not a replacement for kit scaffolding.

<a id="extend-the-labs-into-real-features"></a>

## Extend the activities into real features

Replace fixtures with the Journal's allowed-visible query, preserve pagination and query parameters, and add policy checks to every action. A create form must include `title`, `body`, and `status`; tags/files remain optional. Keep the same shared `PostWriter` contract rather than inventing different business rules in each frontend.

## Common errors and fixes

| Symptom                                      | Cause and fix                                                                                      |
| -------------------------------------------- | -------------------------------------------------------------------------------------------------- |
| Vite manifest not found                      | Build assets or run the Vite development process in the starter-kit app.                           |
| Livewire does not react                      | Include its styles/scripts, check the exact component route/path, and inspect network errors.      |
| Inertia page not found                       | Match journal-search with the lowercase resources/js/pages/journal-search.tsx resolver convention. |
| Search returns an object instead of an array | Call values()->all() after filtering collection props.                                             |
| Props expose private drafts                  | Apply visibility/ownership on the server before passing data to any component.                     |

## Practice and acceptance criteria

Build all three title-search activities and compare the network requests.

- Laravel matches two titles and unknown matches none in every activity.
- Each implementation has a clear action, loading or navigation behavior, and empty state.
- Inertia React builds without TypeScript errors.
- Livewire's component has one root element and stable list keys.
- You can describe how to add real data without losing authorization.

**Need a hint?**

First match the fixed data and expected result counts. Only then substitute the scoped database query.

See the supplied demo and the L12 source checkpoint in the course Resources page.

## Official references

- [Laravel frontend options](https://laravel.com/docs/13.x/frontend)
- [Official starter kits](https://laravel.com/docs/13.x/starter-kits)
- [Livewire 4 quickstart](https://livewire.laravel.com/docs/4.x/quickstart)
- [Inertia 3 forms](https://inertiajs.com/docs/v3/the-basics/forms)
- [Inertia 3 responses](https://inertiajs.com/docs/v3/the-basics/responses)

Examples target Laravel 13 and PHP 8.3–8.5. References reviewed on 3 October 2026; use the documentation matching your installed major version.
