@extends('layouts.app')
@section('title', $post->title.' — Craftsman Journal')
@section('content')
<article class="entry">
    <a class="back-link" href="{{ route('posts.index') }}">← Back to the journal</a>
    <div class="tags">@foreach($post->tags as $tag)<span>{{ $tag->name }}</span>@endforeach @if($post->status === 'draft')<span class="draft">Private draft</span>@endif</div>
    <h1>{{ $post->title }}</h1><p class="entry-meta">By {{ $post->user->name }} · {{ $post->created_at->format('d F Y') }}</p>
    @if($post->cover_path)<img class="entry-cover" src="{{ Storage::disk('public')->url($post->cover_path) }}" alt="Cover for {{ $post->title }}">@endif
    <div class="entry-body">{{ $post->body }}</div>
    @can('downloadAttachment', $post)
        @if($post->attachment_path)
            <p><a class="button secondary" href="{{ route('posts.attachment', $post) }}">Download private attachment</a></p>
        @endif
    @endcan
    @can('update', $post)
        <div class="entry-actions">
            <a class="button" href="{{ route('posts.edit', $post) }}">Edit entry</a>
            <form method="POST" action="{{ route('posts.destroy', $post) }}">
                @csrf
                @method('DELETE')
                <button class="button danger" type="submit">Delete entry and files</button>
            </form>
        </div>
    @endcan
</article>
@endsection
