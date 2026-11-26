<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Craftsman Journal')</title>
    <link rel="stylesheet" href="{{ asset('journal.css') }}">
</head>
<body>
<header class="site-header">
    <a class="brand" href="{{ route('posts.index') }}"><span class="brand-icon">CJ</span> Craftsman Journal</a>
    <nav aria-label="Main navigation">
        <a href="{{ route('posts.index') }}">Explore</a>
        @auth
            <a href="{{ route('posts.index', ['mine' => 1]) }}">My entries</a>
            <a class="button small" href="{{ route('posts.create') }}">New entry</a>
            <form action="{{ route('auth.logout') }}" method="POST">@csrf<button class="text-button" type="submit">Log out</button></form>
        @else
            <a href="{{ route('auth.login') }}">Log in</a>
            <a class="button small" href="{{ route('auth.register') }}">Start writing</a>
        @endauth
    </nav>
</header>
<main>
    @if (session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="error-summary" role="alert"><strong>Please check the form.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer><p>A small place for what you learned today.</p><p>Laravel 13 · Blade · SQLite · A working course example</p></footer>
</body>
</html>
