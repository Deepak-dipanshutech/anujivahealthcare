{{-- Inside of the cart drawer. site.js fetches this; prices come from the server, as on the cart page. --}}
<div class="drawer-content" data-count="{{ $count }}" @if($event ?? null) data-pixel="{{ json_encode($event) }}" @endif>
    @if($error)<p class="flash bad" role="alert">{{ $error }}</p>@endif

    @if($lines->isEmpty())
        <div class="drawer-scroll">
            <div class="drawer-empty">
                <span class="drawer-badge"><x-glyph name="cart" :size="40" /></span>
                <h3>Your cart is empty</h3>
                <p class="muted">Explore our bestsellers below <x-glyph name="down" :size="16" /></p>
                <a class="btn btn-dark" href="{{ route('shop') }}">Continue shopping</a>
                @guest
                    <p class="drawer-account">Have an account?</p>
                    <p class="muted small"><a href="{{ route('login') }}">Log in</a> to check out faster.</p>
                @endguest
            </div>

            @if($bestsellers->isNotEmpty())
                <div class="drawer-picks">
                    <h3>Bestsellers</h3>
                    <ul>
                        @foreach($bestsellers as $product)
                            <li>
                                <a href="{{ $product->url() }}" tabindex="-1" aria-hidden="true">@if($product->image)<img src="{{ asset('uploads/'.$product->image) }}" alt="">@endif</a>
                                <div>
                                    <a class="drawer-name" href="{{ $product->url() }}">{{ $product->name }}</a>
                                    <p class="price">
                                        <strong>₹{{ number_format($product->fromPrice()) }}</strong>
                                        @if($product->discountPercent() > 0)<del>₹{{ number_format($product->mrp()) }}</del>@endif
                                    </p>
                                </div>
                                <form method="post" action="{{ route('cart.add') }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <input type="hidden" name="drawer" value="1">
                                    <button class="btn" aria-label="Add {{ $product->name }} to cart">Add</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @else
        <div class="drawer-scroll">
            @if($free > 0)
                <div class="ship-meter">
                    <p>
                        @if($totals['subtotal'] >= $free)
                            <x-glyph name="check" :size="18" /> You get free shipping
                        @else
                            Add <strong>₹{{ number_format($free - $totals['subtotal']) }}</strong> more for free shipping
                        @endif
                    </p>
                    <progress max="{{ $free }}" value="{{ min($free, $totals['subtotal']) }}" aria-label="Progress to free shipping"></progress>
                </div>
            @endif

            @include('partials.gift-meter', ['subtotal' => $totals['subtotal']])

            <ul class="drawer-lines">
                @foreach($lines as $line)
                    <li>
                        <a href="{{ $line->product->url() }}" tabindex="-1" aria-hidden="true">@if($line->product->image)<img src="{{ asset('uploads/'.$line->product->image) }}" alt="">@endif</a>
                        <div>
                            <a class="drawer-name" href="{{ $line->product->url() }}">{{ $line->product->name }}</a>
                            @if($line->pack)<p class="muted small">{{ $line->pack->label }} · Pack of {{ $line->pack->units }}</p>@endif
                            @unless($line->in_stock)<p class="error">Not enough stock</p>@endunless
                            <div class="drawer-qty">
                                @foreach([[-1, '−', 'Decrease quantity', $line->quantity <= 1], [1, '+', 'Increase quantity', $line->quantity >= \App\Services\Cart::MAX_QTY]] as [$step, $sign, $label, $off])
                                    <form method="post" action="{{ route('cart.update') }}">
                                        @csrf
                                        <input type="hidden" name="key" value="{{ $line->key }}">
                                        <input type="hidden" name="quantity" value="{{ $line->quantity + $step }}">
                                        <input type="hidden" name="drawer" value="1">
                                        <button aria-label="{{ $label }}" @disabled($off)>{{ $sign }}</button>
                                    </form>
                                    @if($step < 0)<span>{{ $line->quantity }}</span>@endif
                                @endforeach
                            </div>
                        </div>
                        <div class="drawer-end">
                            <strong>₹{{ number_format($line->total) }}</strong>
                            <form method="post" action="{{ route('cart.update') }}">
                                @csrf
                                <input type="hidden" name="key" value="{{ $line->key }}">
                                <input type="hidden" name="quantity" value="0">
                                <input type="hidden" name="drawer" value="1">
                                <button class="link small">Remove</button>
                            </form>
                        </div>
                    </li>
                @endforeach
                @if($gift = app(\App\Services\Cart::class)->gift())
                    <li class="gift-line">
                        <a href="{{ $gift->url() }}" tabindex="-1" aria-hidden="true">@if($gift->image)<img src="{{ asset('uploads/'.$gift->image) }}" alt="">@endif</a>
                        <div>
                            <a class="drawer-name" href="{{ $gift->url() }}">{{ $gift->name }}</a>
                            <p><span class="gift-tag"><x-glyph name="gift" :size="14" /> Free gift</span></p>
                        </div>
                        <div class="drawer-end"><strong class="gift-free"><del class="gift-was">₹{{ number_format($gift->price) }}</del> Free</strong></div>
                    </li>
                @endif
            </ul>
        </div>

        <div class="drawer-foot">
            <dl>
                <dt>Subtotal</dt><dd>₹{{ number_format($totals['subtotal']) }}</dd>
                @if($totals['coupon_discount'] > 0)<dt>Coupon {{ $totals['coupon_code'] }}</dt><dd>−₹{{ number_format($totals['coupon_discount']) }}</dd>@endif
                <dt>Shipping</dt><dd>{{ $totals['shipping'] > 0 ? '₹'.number_format($totals['shipping']) : 'Free' }}</dd>
                @if($totals['cod_fee'] > 0)<dt>COD fee</dt><dd>₹{{ number_format($totals['cod_fee']) }}</dd>@endif
                <dt class="total">Total</dt><dd class="total">₹{{ number_format($totals['total']) }}</dd>
            </dl>
            <a class="btn btn-green btn-block" href="{{ route('checkout') }}">Checkout</a>
            <a class="drawer-more" href="{{ route('cart') }}">View cart</a>
        </div>
    @endif
</div>
