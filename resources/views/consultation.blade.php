@extends('layouts.app')

@section('title', 'Free Ayurvedic consultation | '.$siteName)

@section('content')
@php
    $wa = preg_replace('/\D/', '', (string) \App\Models\Setting::get('whatsapp_number'));
    $phone = \App\Models\Setting::get('contact_phone');
@endphp
<header class="page-hero">
    <div class="wrap">
        @if($section?->eyebrow)<p class="contact-kicker"><x-glyph name="leaf" :size="20" /> {{ $section->eyebrow }}</p>@endif
        <h1>{{ $section?->heading ?: 'Free Ayurvedic consultation' }}</h1>
        @if($section?->subheading)<p>{{ $section->subheading }}</p>@endif
    </div>
</header>

<div class="wrap block contact-grid consult-grid">
    <div class="consult-info">
        <section>
            <h2>What you will get</h2>
            <ul class="contact-cards consult-cards">
                <li><span class="pay-icon"><x-glyph name="leaf" /></span><h3>Personalised Ayurvedic guidance</h3></li>
                <li><span class="pay-icon"><x-glyph name="user" /></span><h3>Lifestyle recommendations</h3></li>
                <li><span class="pay-icon"><x-glyph name="flask" /></span><h3>Dietary suggestions</h3></li>
            </ul>
        </section>

        <section>
            <h2>How it works</h2>
            <ol class="how-steps">
                <li><b>1</b><div><h3>Share your concern</h3><p>Fill in the short form.</p></div></li>
                <li><b>2</b><div><h3>We call you back</h3><p>Our team contacts you on your mobile number.</p></div></li>
                <li><b>3</b><div><h3>Get your guidance</h3><p>Suggestions on health, lifestyle and diet.</p></div></li>
            </ol>
        </section>

        @if($wa || $phone)
            <section class="step-card consult-chat">
                <p>Prefer to talk to us directly?</p>
                <div>
                    @if($wa)<a class="btn btn-green" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}?text={{ urlencode('Hello, I would like to book a free consultation.') }}"><x-glyph name="chat" :size="18" /> Book on WhatsApp</a>@endif
                    @if($phone)<a class="btn" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}"><x-glyph name="phone" :size="18" /> {{ $phone }}</a>@endif
                </div>
            </section>
        @endif
    </div>

    <form method="post" action="{{ route('enquiry') }}" class="form step-card contact-form">
        @csrf
        <input type="hidden" name="type" value="consultation">
        <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
        <h2 class="wide">Request a call back</h2>
        <x-field name="name" label="Full name" required wide autocomplete="name" placeholder="Enter your full name" />
        <x-field name="phone" label="Mobile number" type="tel" required autocomplete="tel" maxlength="16" placeholder="+91 XXXXX XXXXX" />
        <x-field name="email" label="Email" type="email" autocomplete="email" placeholder="name@example.com" />
        <x-field name="subject" label="Health concern" wide placeholder="For example: diabetes, digestion, joint care" />
        <x-field name="message" label="Tell us about your concern" type="textarea" required wide placeholder="Since when, and anything else we should know" />
        <button class="btn btn-green"><x-glyph name="phone" :size="18" /> Request a call back</button>
    </form>
</div>
@endsection
