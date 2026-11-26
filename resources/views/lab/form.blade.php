@extends('lab.layout')
@section('title', 'Validation activity')
@section('content')
    <h1>Try a Journal entry</h1>
    <form method="POST" action="{{ route('lab.forms.store') }}" novalidate>
        @csrf
        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title') }}" maxlength="150" required>
        @error('title') <p class="error">{{ $message }}</p> @enderror

        <label for="body">Body</label>
        <textarea id="body" name="body" rows="6" minlength="20" required>{{ old('body') }}</textarea>
        @error('body') <p class="error">{{ $message }}</p> @enderror

        <label for="summary">Summary (optional, up to 280 characters)</label>
        <textarea id="summary" name="summary" rows="3" maxlength="280">{{ old('summary') }}</textarea>
        @error('summary') <p class="error">{{ $message }}</p> @enderror

        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
            <option value="published" @selected(old('status') === 'published')>Published</option>
        </select>
        @error('status') <p class="error">{{ $message }}</p> @enderror

        <button type="submit">Validate preview</button>
    </form>
    @if (session('preview'))
        <h2>{{ session('preview.title') }}</h2>
        <p>{{ session('preview.body') }}</p>
        @if (session('preview.summary'))
            <p><em>{{ session('preview.summary') }}</em></p>
        @endif
        <p>Status: {{ session('preview.status') }}</p>
    @endif
@endsection
