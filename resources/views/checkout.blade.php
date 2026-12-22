@extends('layouts.app')

@section('title', 'Checkout | '.$siteName)

@section('content')
@php
    $mrpTotal = $lines->sum(fn ($line) => $line->mrp * $line->quantity);
    $offMrp = max(0, $mrpTotal - $summary['subtotal']);
    $count = $lines->sum('quantity');
    $selected = old('payment_method', array_key_first($methods));
    $first = $totals[$selected] ?? $summary;
    $savedText = fn (array $t) => ($offMrp + $t['discount']) > 0 ? 'You save ₹'.number_format($offMrp + $t['discount']).' on this order' : '';
@endphp
<div class="wrap block checkout-page">
    <div class="cart-head">
        <h1>Checkout</h1>
        <ol class="steps" aria-label="Order progress">
            <li><a href="{{ route('cart') }}">Cart</a></li>
            <li aria-current="step">Checkout</li>
            <li>Confirmation</li>
        </ol>
    </div>
    @guest<p class="checkout-login"><x-glyph name="user" :size="20" /> <span>Have an account? <a href="{{ route('login') }}">Log in</a>, or continue as a guest.</span></p>@endguest
    @if(empty($methods))<p class="flash bad">No payment method is available right now. Please contact us to order.</p>@endif

    <form method="post" action="{{ route('checkout.store') }}" class="cart-layout" data-once>
        @csrf
        <div class="checkout-main">
            <section class="step-card">
                <h2><b>1</b> Contact details</h2>
                <div class="form">
                    <x-field name="name" label="Full name" required autocomplete="name" :value="$last?->customer_name ?? auth()->user()?->name" />
                    <x-field name="phone" label="Mobile number" type="tel" required autocomplete="tel-national" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" title="Enter a 10 digit mobile number." :value="$last?->customer_phone ?? auth()->user()?->phone" />
                    <x-field name="email" label="Email (for order confirmation)" type="email" autocomplete="email" wide :value="$last?->customer_email ?? auth()->user()?->email" />
                </div>
            </section>

            <section class="step-card">
                <h2><b>2</b> Delivery address</h2>
                <div class="form">
                    <x-field name="address" label="House, street, area" required autocomplete="street-address" wide :value="$last?->shipping_address" />
                    <x-field name="pincode" label="PIN code" required autocomplete="postal-code" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" title="Enter a 6 digit PIN code." :value="$last?->postal_code" />
                    <x-field name="city" label="City" required autocomplete="address-level2" :value="$last?->city" />
                    <x-field name="state" label="State" required wide autocomplete="address-level1" :value="$last?->state" />
                </div>
            </section>

            <section class="step-card">
                <h2 id="pay-title"><b>3</b> Payment method</h2>
                <div class="pay-options" role="radiogroup" aria-labelledby="pay-title">
                    @foreach($methods as $method => $label)
                        <label class="pay-option">
                            <input type="radio" name="payment_method" value="{{ $method }}" @checked($selected === $method)
                                data-total="₹{{ number_format($totals[$method]['total']) }}"
                                data-shipping="{{ $totals[$method]['shipping'] > 0 ? '₹'.number_format($totals[$method]['shipping']) : 'Free' }}"
                                data-discount="−₹{{ number_format($totals[$method]['discount']) }}"
                                data-cod="₹{{ number_format($totals[$method]['cod_fee']) }}"
                                data-save="{{ $savedText($totals[$method]) }}">
                            <span class="pay-icon"><x-glyph :name="$method === 'cod' ? 'truck' : 'shield'" :size="24" /></span>
                            <span>
                                <strong>{{ $label }}</strong>
                                <small>{{ $method === 'cod' ? 'Pay in cash when your order arrives' : 'Paid securely through Razorpay' }}@if($totals[$method]['cod_fee'] > 0) · ₹{{ number_format($totals[$method]['cod_fee']) }} extra @endif</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('payment_method')<small class="error">{{ $message }}</small>@enderror
            </section>
        </div>

        <aside @class(['summary', 'cart-summary', 'is-tall' => $lines->count() > 2])>
            <h2>Order summary <small>{{ $count }} {{ Str::plural('item', $count) }}</small></h2>
            <ul class="checkout-items">
                @foreach($lines as $line)
                    <li>
                        <span class="checkout-thumb">@if($line->product->image)<img src="{{ asset('uploads/'.$line->product->image) }}" alt="">@endif<b>{{ $line->quantity }}</b></span>
                        <span>{{ $line->product->name }}@if($line->pack)<small>{{ $line->pack->label }}</small>@endif<span class="sr-only">, quantity {{ $line->quantity }}</span></span>
                        <strong>₹{{ number_format($line->total) }}</strong>
                    </li>
                @endforeach
                @if($gift = app(\App\Services\Cart::class)->gift())
                    <li>
                        <span class="checkout-thumb">@if($gift->image)<img src="{{ asset('uploads/'.$gift->image) }}" alt="">@endif<b>1</b></span>
                        <span>{{ $gift->name }}<small><span class="gift-tag"><x-glyph name="gift" :size="14" /> Free gift</span></small></span>
                        <strong class="gift-free"><del class="gift-was">₹{{ number_format($gift->price) }}</del> Free</strong>
                    </li>
                @endif
            </ul>
            <dl>
                @if($offMrp > 0)
                    <dt>Total MRP</dt><dd><del>₹{{ number_format($mrpTotal) }}</del></dd>
                    <dt>Discount on MRP</dt><dd class="minus">−₹{{ number_format($offMrp) }}</dd>
                @endif
                <dt>Subtotal</dt><dd>₹{{ number_format($first['subtotal']) }}</dd>
                @if(collect($totals)->max('discount') > 0)<dt>Discount</dt><dd class="minus" data-sum="discount">−₹{{ number_format($first['discount']) }}</dd>@endif
                <dt>Shipping</dt><dd data-sum="shipping">{{ $first['shipping'] > 0 ? '₹'.number_format($first['shipping']) : 'Free' }}</dd>
                @if(collect($totals)->max('cod_fee') > 0)<dt>COD fee</dt><dd data-sum="cod">₹{{ number_format($first['cod_fee']) }}</dd>@endif
                <dt class="total">Total</dt><dd class="total" data-sum="total">₹{{ number_format($first['total']) }}</dd>
            </dl>
            <p class="cart-save" data-sum="save" @if($savedText($first) === '') hidden @endif>{{ $savedText($first) }}</p>
            <button class="btn btn-green btn-block" @disabled(empty($methods))>Place order · <span data-sum="total">₹{{ number_format($first['total']) }}</span></button>
            <p class="muted small terms">By ordering you agree to our <a href="{{ url('terms-and-conditions') }}">terms</a> and <a href="{{ url('refund-and-cancellation') }}">refund policy</a>.</p>
        </aside>
    </form>
</div>
@endsection
