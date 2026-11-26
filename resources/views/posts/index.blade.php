@extends('layouts.app')
@section('title', 'Explore — Craftsman Journal')
@section('content')
<section class="hero">
    <p class="eyebrow">BUILD. LEARN. WRITE IT DOWN.</p>
    <h1>Small discoveries.<br><span>Lasting progress.</span></h1>
    <p class="hero-description">A journal of ideas, experiments, and lessons from the craft of building things. Read a story, or add your own.</p>
    <div class="hero-actions"><a class="button" href="{{ auth()->check() ? route('posts.create') : route('auth.register') }}">Write your next chapter <span aria-hidden="true">↗</span></a><span class="hero-note">Your drafts stay yours.</span></div>
    <div class="hero-art" aria-hidden="true"><div class="paper"><span class="paper-tag">FIELD NOTES / 001</span><strong>One useful thing,<br>every day.</strong><div class="paper-line"></div><div class="paper-line short"></div><span class="paper-mark">Make something.<br>Understand it.<br>Share what you learned.</span></div><div class="art-dot"></div></div>
</section>
<section aria-labelledby="entries-heading">
    <div class="section-header"><div><p class="eyebrow">THE JOURNAL</p><h2 id="entries-heading">{{ request('mine') ? 'Your entries' : 'Latest entries' }}</h2></div>
        <form class="search" method="GET" action="{{ route('posts.index') }}">@if(request('mine'))<input type="hidden" name="mine" value="1">@endif<label class="sr-only" for="q">Search titles</label><input id="q" name="q" type="search" placeholder="Find an idea…" value="{{ $search }}" maxlength="100"><label class="sr-only" for="status">Status</label><select id="status" name="status"><option value="">Any status</option><option value="published" @selected($status === 'published')>Published</option><option value="draft" @selected($status === 'draft')>Drafts</option></select><button type="submit">Search</button></form>
    </div>
    <div class="post-grid">
    @forelse ($posts as $post)
        <article class="post-card">
            @if($post->cover_path)<a class="cover-link" href="{{ route('posts.show', $post) }}"><img class="cover" src="{{ Storage::disk('public')->url($post->cover_path) }}" alt="Cover for {{ $post->title }}" loading="lazy"></a>@else<div class="card-art art-{{ $loop->index % 3 }}" aria-hidden="true"><span>0{{ $loop->iteration }}</span><i></i></div>@endif
            <div class="card-body"><div class="tags">@foreach($post->tags as $tag)<span>{{ $tag->name }}</span>@endforeach @if($post->status === 'draft')<span class="draft">Private draft</span>@endif</div>
            <h3><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h3><p>{{ Str::limit($post->body, 130) }}</p>
            <div class="card-meta"><span class="avatar">{{ mb_substr($post->user->name, 0, 1) }}</span><span>{{ $post->user->name }}<small>{{ $post->created_at->format('d M Y') }} · {{ trans_choice('{0} no published entries yet|{1} :count published entry|[2,*] :count published entries', $post->user->posts_count) }}</small></span><a class="read-link" aria-label="Read {{ $post->title }}" href="{{ route('posts.show', $post) }}">↗</a></div></div>
        </article>
    @empty
        <div class="empty"><h3>No entries found.</h3><p>Try another search, or write your first entry.</p><a href="{{ route('posts.index') }}">Clear filters</a></div>
    @endforelse
    </div>
    <nav class="pagination" aria-label="Entry pages">@if($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}">← Previous</a>@endif<span>Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}</span>@if($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}">Next →</a>@endif</nav>
</section>
@endsection
