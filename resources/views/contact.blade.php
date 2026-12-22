@extends('layouts.app')

@section('title', 'Contact us | '.$siteName)

@section('content')
@php
    $office = fn (string $key) => \App\Models\Setting::get($key, \App\Models\Setting::CONTACT_PAGE[$key]);
    $website = $office('website_address');
@endphp
<header class="page-hero">
    <div class="wrap">
        <h1>Get in Touch With Us</h1>
        <p>Have questions about our authentic Ayurvedic formulations, corporate queries, or your recent orders? Our care team is always here to assist you.</p>
    </div>
</header>

<div class="wrap block contact-grid">
    <section>
        <p class="contact-kicker"><x-glyph name="headset" :size="20" /> We're Here to Help</p>
        <h2>{{ $siteName }} Support</h2>
        <p class="muted">Reach out to us through any of our official channels or visit our corporate office. We ensure swift responses to all customer and partnership inquiries.</p>
        <ul class="contact-cards">
            <li>
                <span class="pay-icon"><x-glyph name="pin" /></span>
                <div>
                    <h3>Corporate Office</h3>
                    <p class="lines-as-typed">{{ $office('store_address') }}</p>
                </div>
            </li>
            <li>
                <span class="pay-icon"><x-glyph name="phone" /></span>
                <div>
                    <h3>Customer Care</h3>
                    <p><a href="tel:{{ preg_replace('/[^\d+]/', '', $office('contact_phone')) }}">{{ $office('contact_phone') }}</a></p>
                    <p class="muted small">{{ $office('care_hours') }}</p>
                </div>
            </li>
            <li>
                <span class="pay-icon"><x-glyph name="mail" /></span>
                <div>
                    <h3>Official Email</h3>
                    <p><a href="mailto:{{ $office('contact_email') }}">{{ $office('contact_email') }}</a></p>
                </div>
            </li>
            <li>
                <span class="pay-icon"><x-glyph name="globe" /></span>
                <div>
                    <h3>Website</h3>
                    <p><a href="{{ Str::startsWith($website, ['http://', 'https://']) ? $website : 'https://'.$website }}">{{ $website }}</a></p>
                </div>
            </li>
        </ul>
    </section>

    <form method="post" action="{{ route('enquiry') }}" class="form step-card contact-form">
        @csrf
        <input type="hidden" name="type" value="contact">
        <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
        <h2 class="wide">Send Us a Message</h2>
        <x-field name="name" label="Full name" required wide autocomplete="name" placeholder="Enter your full name" />
        <x-field name="email" label="Email address" type="email" required autocomplete="email" placeholder="name@example.com" />
        <x-field name="phone" label="Phone number" type="tel" autocomplete="tel" maxlength="16" placeholder="+91 XXXXX XXXXX" />
        <x-field name="subject" label="Subject" wide placeholder="How can we help you?" />
        <x-field name="message" label="Your message" type="textarea" required wide placeholder="Write your inquiry or message details here..." />
        <button class="btn btn-green"><x-glyph name="send" :size="18" /> Send Message</button>
    </form>
</div>
@endsection
