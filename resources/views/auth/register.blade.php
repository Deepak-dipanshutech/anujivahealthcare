@extends('layouts.app')

@section('title', 'Create account | '.$siteName)

@section('content')
<div class="wrap block auth-page">
    <header class="order-hero">
        <span class="order-badge"><x-glyph name="user" :size="30" /></span>
        <h1>Create account</h1>
        <p class="muted">Track orders and reorder in one click.</p>
    </header>
    <form method="post" class="form step-card auth-card">
        @csrf
        <x-field name="name" label="Full name" required wide autocomplete="name" />
        <x-field name="email" label="Email" type="email" required autocomplete="email" />
        <x-field name="phone" label="Mobile number" type="tel" required autocomplete="tel-national" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" title="Enter a 10 digit mobile number." />
        <x-field name="password" label="Password (8+ characters)" type="password" required autocomplete="new-password" minlength="8" />
        <x-field name="password_confirmation" label="Repeat password" type="password" required autocomplete="new-password" minlength="8" />
        <button class="btn btn-green">Create account</button>
    </form>
    <p class="auth-links">Already registered? <a href="{{ route('login') }}">Log in</a></p>
</div>
@endsection
