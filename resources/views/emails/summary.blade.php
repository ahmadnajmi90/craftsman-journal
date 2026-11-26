<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Journal summary</title></head>
<body>
    <h1>Your Craftsman Journal summary</h1>
    <p>Hello {{ $name }},</p>
    <p>You currently have {{ $postCount }} {{ $postCount === 1 ? 'entry' : 'entries' }} in your journal.</p>
    <p><a href="{{ route('posts.index') }}">Open your journal</a></p>
    <p>This learning demo counts entries when the queued job executes.</p>
</body>
</html>
