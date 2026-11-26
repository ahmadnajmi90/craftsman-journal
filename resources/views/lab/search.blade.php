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
