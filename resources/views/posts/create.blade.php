@extends('layouts.app')
@section('title', 'New entry — Craftsman Journal')
@section('content')
<section class="form-page"><p class="eyebrow">YOUR NEXT CHAPTER</p><h1>Write something worth keeping.</h1><p class="muted">Capture an idea now. Share it when you are ready.</p><form action="{{ route('posts.store') }}" method="POST" enctype="multipart/form-data">@include('posts._form')</form></section>
@endsection
