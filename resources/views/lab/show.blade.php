@extends('lab.layout')
@section('title', $post['title'])
@section('content')
    <h1>{{ $post['title'] }}</h1>
    <p>Entry ID: {{ $post['id'] }}</p>
    <a href="{{ route('lab.posts.index') }}">Back to practice entries</a>
@endsection
