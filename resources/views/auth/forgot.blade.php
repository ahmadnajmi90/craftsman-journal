@extends('layouts.app')
@section('content')
<section class="auth-page"><p class="eyebrow">ACCOUNT RECOVERY</p><h1>Reset your password.</h1><p>In the local demo, email is written to <code>storage/logs/laravel.log</code>.</p><form action="{{ route('password.email') }}" method="POST">@csrf<div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required></div><button class="button" type="submit">Send reset link</button></form></section>
@endsection
