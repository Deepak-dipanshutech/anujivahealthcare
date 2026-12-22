@extends('layouts.app')

@section('title', 'Order '.$order->order_number.' | '.$siteName)

@section('content')
@php
    $cancelled = $order->order_status === 'cancelled';
    $awaiting = $order->order_status === 'awaiting_payment';
@endphp
<div class="wrap block order-page">
    <header class="order-hero">
        <span @class(['order-badge', 'bad' => $cancelled, 'wait' => $awaiting])><x-glyph :name="$cancelled ? 'close' : ($awaiting ? 'shield' : 'check')" :size="38" /></span>
        @if($cancelled)
            <h1>Order cancelled</h1>
        @elseif($awaiting)
            <h1>Payment pending</h1>
            <p class="muted">Complete the payment to confirm your order.</p>
            <a class="btn btn-green no-print" href="{{ route('payment.show', $order->order_number) }}">Pay now</a>
        @else
            <h1>Thank you, your order is placed</h1>
            <p class="muted">Keep your order number to track it with your mobile number.</p>
        @endif
        <p class="order-no">
            <span>Order <b>{{ $order->order_number }}</b></span>
            <span class="muted">{{ $order->created_at->format('d M Y') }}</span>
            <button type="button" class="link no-print" data-copy="{{ $order->order_number }}" hidden>Copy</button>
        </p>
    </header>

    @if($cancelled && $order->payment_status === 'paid')<p class="flash bad">We received your payment for this cancelled order. It will be refunded; contact us with your order number.</p>@endif

    @include('partials.order-progress')

    <div class="cart-layout">
        <div class="checkout-main">
            <section class="step-card">
                <h2>Items in your order</h2>
                @include('partials.order-items')
            </section>

            <section class="step-card order-facts">
                <div>
                    <h2>Delivery address</h2>
                    <p><b>{{ $order->customer_name }}</b></p>
                    <p>{{ $order->shipping_address }}</p>
                    <p>{{ $order->city }}, {{ $order->state }} {{ $order->postal_code }}</p>
                    <p class="muted">{{ $order->customer_phone }}@if($order->customer_email) · {{ $order->customer_email }}@endif</p>
                </div>
                <div>
                    <h2>Payment</h2>
                    <p><b>{{ $order->payment_method === 'cod' ? 'Cash on delivery' : 'Online payment' }}</b></p>
                    <p>@include('partials.order-badges')</p>
                </div>
            </section>
        </div>

        <aside class="summary cart-summary">
            <h2>Price details</h2>
            @include('partials.order-totals')
            <div class="order-actions no-print">
                <a class="btn btn-green btn-block" href="{{ route('shop') }}">Continue shopping <x-glyph name="arrow" :size="18" /></a>
                <a class="btn btn-block" href="{{ route('track') }}"><x-glyph name="truck" :size="18" /> Track order</a>
                <button type="button" class="btn btn-block" data-print>Print</button>
                @if(auth()->check() && $order->user_id === auth()->id())
                    <form method="post" action="{{ route('account.reorder', $order->order_number) }}">@csrf<button class="btn btn-block">Order again</button></form>
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection
