@extends('layouts.app')
@section('content')
<section class="auth-page"><h1>Verify your email.</h1><p>Use the verification link from the configured mail channel. Local demo messages are in <code>storage/logs/laravel.log</code>.</p>@if(auth()->user()->hasVerifiedEmail())<div class="notice">Your address is already verified.</div>@else<form action="{{ route('verification.send') }}" method="POST">@csrf<button class="button" type="submit">Send another link</button></form>@endif</section>
@endsection
