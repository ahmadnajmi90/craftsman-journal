@extends('layouts.app')
@section('title', 'Edit entry — Craftsman Journal')
@section('content')
<section class="form-page"><p class="eyebrow">KEEP REFINING</p><h1>Edit your entry.</h1><p class="muted">The URL stays stable when you change the title.</p><form action="{{ route('posts.update', $post) }}" method="POST" enctype="multipart/form-data">@method('PUT') @include('posts._form')</form></section>
@endsection
