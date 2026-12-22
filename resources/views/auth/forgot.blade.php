@extends('layouts.app')

@section('title', 'Reset password | '.$siteName)

@section('content')
<div class="wrap block auth-page">
    <header class="order-hero">
        <span class="order-badge"><x-glyph name="mail" :size="30" /></span>
        <h1>Reset password</h1>
        <p class="muted">Enter your email and we will send you a link to set a new password.</p>
    </header>
    <form method="post" action="{{ route('password.email') }}" class="form step-card auth-card">
        @csrf
        <x-field name="email" label="Your email" type="email" required wide autocomplete="email" />
        <button class="btn btn-green">Send reset link</button>
    </form>
    <p class="auth-links"><a href="{{ route('login') }}">Back to log in</a></p>
</div>
@endsection
