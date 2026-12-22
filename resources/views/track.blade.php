@extends('layouts.app')

@section('title', 'Track your order | '.$siteName)

@section('content')
<div class="wrap block order-page">
    <header class="order-hero">
        <span class="order-badge"><x-glyph name="truck" :size="38" /></span>
        <h1>Track your order</h1>
        <p class="muted">Enter your order number and the mobile number used on the order.</p>
    </header>

    <form method="post" action="{{ route('track') }}#result" class="form step-card track-form">
        @csrf
        <x-field name="order_number" label="Order number" required placeholder="ANV-…" autocomplete="off" :value="request()->input('order_number')" />
        <x-field name="phone" label="Mobile number" type="tel" required autocomplete="tel-national" inputmode="numeric" :value="request()->input('phone')" />
        <button class="btn btn-green">Track order <x-glyph name="arrow" :size="18" /></button>
    </form>

    <div id="result" class="track-result">
        @if($notFound)<p class="flash bad" role="alert">No order matches that number and mobile.</p>@endif
        @if($order)
            <section class="step-card track-head">
                <div>
                    <h2>Order {{ $order->order_number }}</h2>
                    <p class="muted">Placed on {{ $order->created_at->format('d M Y') }}</p>
                </div>
                <p>
                    @include('partials.order-badges')
                </p>
            </section>
            @if($order->order_status === 'cancelled' && $order->payment_status === 'paid')<p class="flash bad">We received your payment for this cancelled order. It will be refunded; contact us with your order number.</p>@endif
            @include('partials.order-progress')

            <div class="cart-layout">
                <div class="checkout-main">
                    <section class="step-card">
                        <h2>Items in your order</h2>
                        @include('partials.order-items')
                    </section>
                </div>
                <aside class="summary cart-summary">
                    <h2>Price details</h2>
                    @include('partials.order-totals')
                    <div class="order-actions">
                        <a class="btn btn-green btn-block" href="{{ route('shop') }}">Continue shopping</a>
                        @if(auth()->check() && $order->user_id === auth()->id())
                            <form method="post" action="{{ route('account.reorder', $order->order_number) }}">@csrf<button class="btn btn-block">Order again</button></form>
                        @endif
                    </div>
                </aside>
            </div>
        @endif
    </div>
</div>
@endsection
