@extends('layouts.app')

@section('title', 'New password | '.$siteName)

@section('content')
<div class="wrap block auth-page">
    <header class="order-hero">
        <span class="order-badge"><x-glyph name="shield" :size="30" /></span>
        <h1>Set a new password</h1>
        <p class="muted">Choose a password with 8 or more characters.</p>
    </header>
    <form method="post" action="{{ route('password.store') }}" class="form step-card auth-card">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" required wide autocomplete="email" :value="$email" />
        <x-field name="password" label="New password" type="password" required wide autocomplete="new-password" minlength="8" />
        <x-field name="password_confirmation" label="Repeat password" type="password" required wide autocomplete="new-password" minlength="8" />
        <button class="btn btn-green">Save password</button>
    </form>
</div>
@endsection
