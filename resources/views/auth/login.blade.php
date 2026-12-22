@extends('layouts.app')

@section('title', 'Log in | '.$siteName)

@section('content')
<div class="wrap block auth-page">
    <header class="order-hero">
        <span class="order-badge"><x-glyph name="user" :size="30" /></span>
        <h1>Welcome back</h1>
        <p class="muted">Log in to see your orders and check out faster.</p>
    </header>
    <form method="post" class="form step-card auth-card">
        @csrf
        <x-field name="email" label="Email" type="email" required wide autocomplete="username" />
        <x-field name="password" label="Password" type="password" required wide autocomplete="current-password" />
        <div class="auth-row wide">
            <label class="check"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
            <a href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="btn btn-green">Log in</button>
    </form>
    <p class="auth-links">New here? <a href="{{ route('register') }}">Create an account</a></p>
</div>
@endsection
