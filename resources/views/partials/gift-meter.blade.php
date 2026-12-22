{{-- Free gift: how far the cart is from it (nothing once earned or when the gift is not on sale). --}}
@php($cart = app(\App\Services\Cart::class))
@if(! $cart->gift() && ($giftProduct = $cart->giftProduct()) && $giftProduct->inStock())
    @php($from = \App\Services\Cart::GIFT_FROM)
    <div class="ship-meter gift-meter">
        <p><x-glyph name="gift" :size="18" /> Add <strong>₹{{ number_format(max(0, $from - $subtotal)) }}</strong> more to get a free {{ \Illuminate\Support\Str::before($giftProduct->name, ' |') }}</p>
        <progress max="{{ $from }}" value="{{ min($from, $subtotal) }}" aria-label="Progress to the free gift"></progress>
    </div>
@endif
