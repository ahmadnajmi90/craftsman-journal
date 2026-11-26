<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Journal activity')</title>
    <style>
        body { max-width: 48rem; margin: 2rem auto; padding: 1rem; font: 1rem/1.6 system-ui; }
        label { display: block; margin-top: 1rem; }
        input, textarea, select { max-width: 100%; }
        .error { color: #b91c1c; }
    </style>
</head>
<body>
    <nav><a href="{{ route('lab.posts.index') }}">Practice entries</a></nav>
    @if (session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif
    <main>@yield('content')</main>
    @include('lab.footer')
</body>
</html>
