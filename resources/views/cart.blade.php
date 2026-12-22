@extends('layouts.app')

@section('title', 'Your cart | '.$siteName)

@section('content')
<div class="wrap block cart-page">
    @if($lines->isEmpty())
        <div class="cart-empty">
            <span class="drawer-badge"><x-glyph name="cart" :size="40" /></span>
            <h1>Your cart is empty</h1>
            <p class="muted">Looks like you have not added anything yet.</p>
            <a class="btn btn-green" href="{{ route('shop') }}">Start shopping</a>
        </div>
        @if($bestsellers->isNotEmpty())
            <div class="section-head">
                <div><h2>Bestsellers</h2></div>
                <a class="view-all" href="{{ route('shop') }}">View all <x-glyph name="arrow" :size="17" /></a>
            </div>
            <div class="grid">@foreach($bestsellers as $product)<x-product-card :product="$product" />@endforeach</div>
        @endif
    @else
        @php
            $count = $lines->sum('quantity');
            $mrpTotal = $lines->sum(fn ($line) => $line->mrp * $line->quantity);
            $offMrp = max(0, $mrpTotal - $totals['subtotal']);
            $saved = $offMrp + $totals['coupon_discount'];
            $free = (float) \App\Models\Setting::get('free_shipping_threshold');
            $couponOn = $coupon && $totals['coupon_discount'] > 0;
        @endphp
        <div class="cart-head">
            <h1>Your cart <small>{{ $count }} {{ Str::plural('item', $count) }}</small></h1>
            <a class="view-all" href="{{ route('shop') }}">Continue shopping <x-glyph name="arrow" :size="17" /></a>
        </div>
        <div class="cart-layout">
            <div>
                @if($free > 0)
                    <div class="ship-meter">
                        <p>
                            @if($totals['subtotal'] >= $free)
                                <x-glyph name="check" :size="18" /> You get free shipping
                            @else
                                <x-glyph name="truck" :size="18" /> Add <strong>₹{{ number_format($free - $totals['subtotal']) }}</strong> more for free shipping
                            @endif
                        </p>
                        <progress max="{{ $free }}" value="{{ min($free, $totals['subtotal']) }}" aria-label="Progress to free shipping"></progress>
                    </div>
                @endif
                @include('partials.gift-meter', ['subtotal' => $totals['subtotal']])

                <ul class="cart-items">
                    @foreach($lines as $line)
                        <li>
                            <a class="cart-thumb" href="{{ $line->product->url() }}" tabindex="-1" aria-hidden="true">@if($line->product->image)<img src="{{ asset('uploads/'.$line->product->image) }}" alt="">@endif</a>
                            <div class="cart-info">
                                <a class="cart-name" href="{{ $line->product->url() }}">{{ $line->product->name }}</a>
                                @if($line->pack)<p class="muted small">{{ $line->pack->label }} · Pack of {{ $line->pack->units }}</p>@endif
                                <p class="price">
                                    <strong>₹{{ number_format($line->unit_price) }}</strong>
                                    @if($line->mrp > $line->unit_price)
                                        <del>₹{{ number_format($line->mrp) }}</del>
                                        <span class="cart-off">{{ round(($line->mrp - $line->unit_price) / $line->mrp * 100) }}% OFF</span>
                                    @endif
                                </p>
                                @unless($line->in_stock)<p class="error">Not enough stock</p>@endunless
                            </div>
                            <strong class="cart-total">₹{{ number_format($line->total) }}</strong>
                            <div class="cart-actions">
                                <div class="stepper" role="group" aria-label="Quantity">
                                    @foreach([[-1, '−', 'Decrease quantity of '.$line->product->name, $line->quantity <= 1], [1, '+', 'Increase quantity of '.$line->product->name, $line->quantity >= \App\Services\Cart::MAX_QTY]] as [$step, $sign, $label, $off])
                                        <form method="post" action="{{ route('cart.update') }}">
                                            @csrf
                                            <input type="hidden" name="key" value="{{ $line->key }}">
                                            <input type="hidden" name="quantity" value="{{ $line->quantity + $step }}">
                                            <button aria-label="{{ $label }}" @disabled($off)>{{ $sign }}</button>
                                        </form>
                                        @if($step < 0)<span>{{ $line->quantity }}</span>@endif
                                    @endforeach
                                </div>
                                <form method="post" action="{{ route('cart.update') }}">
                                    @csrf
                                    <input type="hidden" name="key" value="{{ $line->key }}">
                                    <input type="hidden" name="quantity" value="0">
                                    <button class="link" aria-label="Remove {{ $line->product->name }}">Remove</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                    @if($gift = app(\App\Services\Cart::class)->gift())
                        <li class="gift-line">
                            <a class="cart-thumb" href="{{ $gift->url() }}" tabindex="-1" aria-hidden="true">@if($gift->image)<img src="{{ asset('uploads/'.$gift->image) }}" alt="">@endif</a>
                            <div class="cart-info">
                                <a class="cart-name" href="{{ $gift->url() }}">{{ $gift->name }}</a>
                                <p><span class="gift-tag"><x-glyph name="gift" :size="14" /> Free gift</span> <span class="muted small">Qty 1</span></p>
                            </div>
                            <strong class="cart-total gift-free"><del class="gift-was">₹{{ number_format($gift->price) }}</del> Free</strong>
                        </li>
                    @endif
                </ul>
            </div>

            <aside class="summary cart-summary">
                <h2>Order summary</h2>

                @if($couponOn)
                    <form method="post" action="{{ route('cart.coupon') }}" class="coupon-on">
                        @csrf
                        <input type="hidden" name="code" value="">
                        <span><x-glyph name="check" :size="18" /> <b>{{ $coupon->code }}</b> applied</span>
                        <button class="link">Remove</button>
                    </form>
                @else
                    <form method="post" action="{{ route('cart.coupon') }}" class="coupon">
                        @csrf
                        <input name="code" placeholder="Coupon code" aria-label="Coupon code" value="{{ $coupon?->code }}">
                        <button class="btn">Apply</button>
                    </form>
                    @if($coupon && ($why = $coupon->problemFor($totals['subtotal'], app(\App\Services\Cart::class)->buyer())))<p class="error">{{ $why }}</p>@endif
                    @php($welcome = \App\Models\Coupon::where('first_order_only', true)->where('is_active', true)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->orderByDesc('value')->first())
                    @if($welcome && $welcome->type === 'percent' && (! $coupon || $coupon->id !== $welcome->id) && ! (($who = app(\App\Services\Cart::class)->buyer()) && $welcome->problemFor($totals['subtotal'], $who)))
                        <form method="post" action="{{ route('cart.coupon') }}" class="coupon-hint">
                            @csrf
                            <input type="hidden" name="code" value="{{ $welcome->code }}">
                            <p><x-glyph name="gift" :size="16" /> New here? Get <strong>{{ rtrim(rtrim(number_format($welcome->value, 2), '0'), '.') }}% OFF</strong> your first order with code <b>{{ $welcome->code }}</b> <button class="link">Apply</button></p>
                        </form>
                    @endif
                @endif

                <dl>
                    @if($offMrp > 0)
                        <dt>Total MRP</dt><dd><del>₹{{ number_format($mrpTotal) }}</del></dd>
                        <dt>Discount on MRP</dt><dd class="minus">−₹{{ number_format($offMrp) }}</dd>
                    @endif
                    <dt>Subtotal</dt><dd>₹{{ number_format($totals['subtotal']) }}</dd>
                    @if($totals['coupon_discount'] > 0)<dt>Coupon {{ $totals['coupon_code'] }}</dt><dd class="minus">−₹{{ number_format($totals['coupon_discount']) }}</dd>@endif
                    <dt>Shipping</dt><dd>{{ $totals['shipping'] > 0 ? '₹'.number_format($totals['shipping']) : 'Free' }}</dd>
                    @if($totals['cod_fee'] > 0)<dt>COD fee</dt><dd>₹{{ number_format($totals['cod_fee']) }}</dd>@endif
                    <dt class="total">Total</dt><dd class="total">₹{{ number_format($totals['total']) }}</dd>
                </dl>
                @if($saved > 0)<p class="cart-save">You save ₹{{ number_format($saved) }} on this order</p>@endif
                <a class="btn btn-green btn-block" href="{{ route('checkout') }}">Proceed to checkout <x-glyph name="arrow" :size="18" /></a>
                <ul class="cart-trust">
                    <li><x-glyph name="shield" :size="17" /> Secure checkout</li>
                    @if(\App\Models\Setting::get('cod_enabled') === '1')<li><x-glyph name="check" :size="17" /> Cash on delivery</li>@endif
                    <li><x-glyph name="leaf" :size="17" /> Ayurvedic formulations</li>
                </ul>
            </aside>
        </div>

        <div class="cart-bar">
            <div class="wrap">
                <span><b>₹{{ number_format($totals['total']) }}</b><small>{{ $count }} {{ Str::plural('item', $count) }}</small></span>
                <a class="btn btn-green" href="{{ route('checkout') }}">Checkout</a>
            </div>
        </div>
    @endif
</div>
@endsection
