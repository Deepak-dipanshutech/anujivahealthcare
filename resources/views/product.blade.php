@extends('layouts.app')

@section('title', ($product->meta_title ?: $product->name).' | '.$siteName)
@section('description', Str::limit(strip_tags($product->meta_description ?: $product->short_description ?: $product->description), 160, ''))

@push('head')
<script type="application/ld+json" id="ld-product">{!! json_encode(array_filter([
    '@@context' => 'https://schema.org', '@@type' => 'Product', 'name' => $product->name,
    'image' => $product->image ? asset('uploads/'.$product->image) : null,
    'description' => strip_tags((string) $product->short_description),
    'brand' => ['@@type' => 'Brand', 'name' => $siteName],
    'offers' => ['@@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => $product->fromPrice(),
        'availability' => 'https://schema.org/'.($product->inStock() ? 'InStock' : 'OutOfStock'), 'url' => $product->url()],
    'aggregateRating' => $reviews->isNotEmpty() ? ['@@type' => 'AggregateRating', 'ratingValue' => round($reviews->avg('rating'), 1), 'reviewCount' => $reviews->count()] : null,
]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div id="pdp-root">
@php
    $packs = $product->activePacks;
    $gallery = collect([$product->image])->merge($product->images->pluck('path'))->filter()->unique()->values();
    $saving = fn (float $was, float $now) => $was > $now ? 'Save ₹'.number_format($was - $now).' ('.round(($was - $now) / $was * 100).'% off)' : '';
    $off = $saving($product->mrp(), $product->fromPrice());
    $freeOver = (float) \App\Models\Setting::get('free_shipping_threshold', 999);
    $cod = (bool) \App\Models\Setting::get('cod_enabled');
@endphp
<div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a> /
        @if($product->category)<a href="{{ route('category', $product->category->slug) }}">{{ $product->category->name }}</a> /@endif
        <span>{{ $product->name }}</span>
    </nav>

    <div class="pdp">
        <div @class(['gallery', 'single' => $gallery->count() < 2]) data-gallery>
            <div class="gallery-main">
                <div class="gallery-track">
                    @foreach($gallery as $i => $path)
                        <a class="slide" href="{{ asset('uploads/'.$path) }}" data-open="{{ $i }}" aria-label="View image {{ $i + 1 }} of {{ $gallery->count() }} full screen">
                            <img src="{{ asset('uploads/'.$path) }}" alt="{{ $i ? '' : $product->name }}" width="700" height="700" @if($i) loading="lazy" @endif>
                        </a>
                    @endforeach
                </div>
                @if($gallery->count() > 1)
                    <button type="button" class="g-nav prev" data-step-image="-1" aria-label="Previous image" hidden><x-glyph name="chevron" :size="20" /></button>
                    <button type="button" class="g-nav next" data-step-image="1" aria-label="Next image" hidden><x-glyph name="chevron" :size="20" /></button>
                    <span class="g-count" hidden>1 / {{ $gallery->count() }}</span>
                @endif
                @if($gallery->isNotEmpty())<span class="g-zoom" aria-hidden="true"><x-glyph name="search" :size="18" /></span>@endif
            </div>
            @if($gallery->count() > 1)
                <div class="thumbs">
                    @foreach($gallery as $i => $path)
                        <button type="button" data-go="{{ $i }}" aria-label="Image {{ $i + 1 }}" @class(['on' => ! $i])><img src="{{ asset('uploads/'.$path) }}" alt="" loading="lazy"></button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="buy">
            @if($product->category)<a class="pdp-cat" href="{{ route('category', $product->category->slug) }}">{{ $product->category->name }}</a>@endif
            <h1>{{ $product->name }}</h1>
            @if($reviews->isNotEmpty())<a href="#reviews"><x-stars :rating="$reviews->avg('rating')" :count="$reviews->count()" /></a>@endif
            @if($product->hasVariants())
                <div class="sizes" role="group" aria-label="Choose size">
                    <span class="sizes-label">Size</span>
                    @foreach($product->variants as $size)
                        <a href="{{ $size->url() }}" data-variant @class(['size-chip', 'out' => ! $size->inStock()]) @if($size->is($product)) aria-current="true" @endif>{{ $size->volume ?: $size->name }}</a>
                    @endforeach
                </div>
            @endif
            <div class="pdp-price">
                <p class="price big">
                    <strong data-price>₹{{ number_format($product->fromPrice()) }}</strong>
                    <del data-mrp @if($product->mrp() <= $product->fromPrice()) hidden @endif>₹{{ number_format($product->mrp()) }}</del>
                </p>
                <span class="off-chip" data-off-chip @if($off === '') hidden @endif>{{ $off }}</span>
            </div>
            <p class="muted pdp-tax">Inclusive of all taxes @if($product->volume)· {{ $product->volume }}@endif</p>
            @if($product->short_description)<p class="pdp-short">{{ $product->short_description }}</p>@endif

            <form method="post" action="{{ route('cart.add') }}" id="buy-form">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                @if($packs->isNotEmpty())
                    <fieldset class="packs">
                        <legend>Choose your pack</legend>
                        @foreach($packs as $i => $pack)
                            @php($was = $i ? (float) $pack->regular_price : max((float) $pack->regular_price, (float) $product->price))
                            <label class="pack">
                                <input type="radio" name="pack_id" value="{{ $pack->id }}" @checked(! $i)
                                    data-price="₹{{ number_format($pack->price) }}"
                                    data-mrp="{{ $was > (float) $pack->price ? '₹'.number_format($was) : '' }}"
                                    data-off="{{ $saving($was, (float) $pack->price) }}">
                                <span class="pack-box">
                                    @if($pack->savings() > 0)<span class="pack-save">SAVE ₹{{ number_format($pack->savings()) }}</span>@endif
                                    @if($product->image)<img src="{{ asset('uploads/'.$product->image) }}" alt="" loading="lazy">@endif
                                    <span class="pack-text">
                                        @if($pack->badge)<span class="pack-badge">{{ $pack->badge }}</span>@endif
                                        <span class="pack-label">{{ $pack->label }} · Pack of {{ $pack->units }}</span>
                                        <span class="pack-price">₹{{ number_format($pack->price) }} @if($pack->savings() > 0)<del>₹{{ number_format($pack->regular_price) }}</del>@endif</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                @endif

                @if($product->inStock())
                    <div class="buy-row">
                        <div class="qty-step" data-stepper>
                            <button type="button" data-step="-1" aria-label="Decrease quantity" hidden>−</button>
                            <input type="number" name="quantity" value="1" min="1" max="20" inputmode="numeric" aria-label="Quantity">
                            <button type="button" data-step="1" aria-label="Increase quantity" hidden>+</button>
                        </div>
                        <button class="btn add-cart"><x-glyph name="cart" :size="19" /> Add to cart</button>
                        <button class="btn btn-green buy-now" name="buy_now" value="1">Buy now <x-glyph name="arrow" :size="18" /></button>
                    </div>
                @else
                    <p class="flash bad">Out of stock</p>
                @endif
            </form>

            @if($product->is_combo && ($parts = $product->comboItems->where('is_active', true))->isNotEmpty())
                <section class="combo-box" aria-labelledby="combo-title">
                    <h2 id="combo-title"><x-glyph name="gift" :size="20" /> What is in this combo</h2>
                    <ul>
                        @foreach($parts as $part)
                            <li><a href="{{ $part->url() }}">
                                <span class="combo-thumb">@if($part->image)<img src="{{ asset('uploads/'.$part->image) }}" alt="" width="72" height="72" loading="lazy">@endif</span>
                                <span class="combo-part"><strong>{{ trim(Str::before($part->name, '|')) }}</strong><small>@if($part->volume){{ $part->volume }} · @endif₹{{ number_format($part->fromPrice()) }} separately</small></span>
                                <x-glyph name="arrow" :size="18" />
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <ul class="assure">
                <li><x-glyph name="truck" :size="22" /> Free shipping over ₹{{ number_format($freeOver) }}</li>
                @if($cod)<li><x-glyph name="check" :size="22" /> Cash on delivery</li>@endif
                <li><x-glyph name="leaf" :size="22" /> Ayurvedic &amp; natural</li>
                <li><x-glyph name="shield" :size="22" /> Secure checkout</li>
            </ul>

            <div class="details">
                @if($product->description)<details open><summary>Product description</summary><div class="rich">{!! strip_tags($product->description, ['p', 'br', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'h2', 'h3', 'h4', 'table', 'tr', 'td', 'th', 'tbody']) !!}</div></details>@endif
                @foreach(['key_ingredients' => 'Key ingredients', 'health_benefits' => 'Health benefits', 'dosage' => 'How to use'] as $field => $label)
                    @if(trim(strip_tags((string) $product->$field)) !== '')
                        <details><summary>{{ $label }}</summary>@include('partials.rich-text', ['text' => $product->$field])</details>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    <div class="consult slim">
        <div><h2>Not sure what suits you?</h2><p>Talk to our Ayurvedic experts for free.</p></div>
        <a class="btn btn-light" href="{{ route('consultation') }}">Book free consultation</a>
    </div>
</div>

<div class="pdp-bands">
    @if($product->faqs->isNotEmpty())
        <section class="pdp-band"><div class="wrap pdp-faq">
            <h2>Frequently asked questions</h2>
            <div class="details">
                @foreach($product->faqs as $faq)<details><summary>{{ $faq->question }}</summary><div class="rich">{{ $faq->answer }}</div></details>@endforeach
            </div>
        </div></section>
    @endif

    <section class="pdp-band" id="reviews"><div class="wrap">
        <h2>Customer reviews</h2>
        <div @class(['reviews-grid', 'solo' => $reviews->isEmpty() && ! auth()->check()])>
            <div class="step-card review-summary">
                @if($reviews->isNotEmpty())
                    <strong>{{ number_format($reviews->avg('rating'), 1) }}</strong>
                    <x-stars :rating="$reviews->avg('rating')" :count="$reviews->count()" />
                @else
                    <p class="muted">No reviews yet.</p>
                @endif
                @guest<a class="btn" href="{{ route('login') }}">Log in to write a review</a>@endguest
            </div>
            <div class="review-list">
                @foreach($reviews as $review)
                    <article class="step-card review"><x-stars :rating="$review->rating" /> <strong>{{ $review->title }}</strong><p>{{ $review->comment }}</p><small class="muted">{{ $review->name }} · {{ $review->created_at?->format('d M Y') }}</small></article>
                @endforeach
                @auth
                    <form method="post" action="{{ route('review', $product->slug) }}" class="form step-card">
                        @csrf
                        <h3 class="wide">Write a review</h3>
                        <label class="field"><span>Your rating</span>
                            <select name="rating">@foreach([5, 4, 3, 2, 1] as $n)<option value="{{ $n }}">{{ $n }} out of 5</option>@endforeach</select>
                        </label>
                        <x-field name="title" label="Title" />
                        <x-field name="comment" label="Your review" type="textarea" required wide />
                        <button class="btn btn-dark">Submit review</button>
                    </form>
                @endauth
            </div>
        </div>
    </div></section>

    @if($related->isNotEmpty())
        <section class="pdp-band"><div class="wrap">
            <h2>You may also like</h2>
            <div class="grid">@foreach($related as $item)<x-product-card :product="$item" />@endforeach</div>
        </div></section>
    @endif
</div>

@if($product->inStock())
    <div class="sticky-buy" hidden>
        <div class="wrap">
            <div class="sticky-info">
                @if($product->image)<img src="{{ asset('uploads/'.$product->image) }}" alt="">@endif
                <span><b>{{ Str::limit($product->name, 45) }}</b><strong data-price>₹{{ number_format($product->fromPrice()) }}</strong></span>
            </div>
            <div class="sticky-actions">
                <button class="btn" form="buy-form">Add to cart</button>
                <button class="btn btn-green" form="buy-form" name="buy_now" value="1">Buy now</button>
            </div>
        </div>
    </div>
@endif
@if($gallery->isNotEmpty())
    <dialog class="lightbox" aria-label="{{ $product->name }} images">
        <div class="lb-top">
            <span class="g-count">1 / {{ $gallery->count() }}</span>
            <button type="button" class="icon-btn lb-close" aria-label="Close"><x-glyph name="close" /></button>
        </div>
        <div class="lb-stage">
            <div class="lb-track">
                @foreach($gallery as $i => $path)
                    <div class="lb-slide"><img src="{{ asset('uploads/'.$path) }}" alt="{{ $product->name }}, image {{ $i + 1 }}" loading="lazy" draggable="false"></div>
                @endforeach
            </div>
            @if($gallery->count() > 1)
                <button type="button" class="g-nav prev" data-step-image="-1" aria-label="Previous image"><x-glyph name="chevron" :size="22" /></button>
                <button type="button" class="g-nav next" data-step-image="1" aria-label="Next image"><x-glyph name="chevron" :size="22" /></button>
            @endif
        </div>
        @if($gallery->count() > 1)
            <div class="lb-thumbs">
                @foreach($gallery as $i => $path)
                    <button type="button" data-go="{{ $i }}" aria-label="Image {{ $i + 1 }}" @class(['on' => ! $i])><img src="{{ asset('uploads/'.$path) }}" alt="" loading="lazy"></button>
                @endforeach
            </div>
        @endif
    </dialog>
@endif
</div>
@endsection
