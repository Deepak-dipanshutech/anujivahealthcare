@if($banners->isNotEmpty())
    {{-- The banner takes 70%; the combo products (ShopController::heroProducts) slide in the other 30%. --}}
    <div @class(['hero-split', 'has-side' => $heroProducts->isNotEmpty()])>
    <section class="hero" aria-label="Offers" data-slider>
        <div class="hero-track">
            @foreach($banners as $i => $banner)
                <a class="hero-slide" href="{{ $banner->link ?: route('shop') }}">
                    <picture>
                        @if($banner->mobile_image)<source media="(max-width: 700px)" srcset="{{ asset('uploads/'.$banner->mobile_image) }}">@endif
                        <img src="{{ asset('uploads/'.$banner->image) }}" alt="{{ $banner->title ?: 'Offer '.($i + 1) }}" @if($i) loading="lazy" @else fetchpriority="high" @endif>
                    </picture>
                </a>
            @endforeach
        </div>
        @if($banners->count() > 1)
            <div class="dots">@foreach($banners as $i => $banner)<button type="button" aria-label="Show offer {{ $i + 1 }}" @class(['on' => ! $i])></button>@endforeach</div>
        @endif
    </section>
    @if($heroProducts->isNotEmpty())
        <aside class="hero-side" aria-label="Featured products" data-pslider>
            <div class="pslide-track">
                @foreach($heroProducts as $i => $item)
                    @php($off = $item->discountPercent())
                    @php($saving = $item->savingLabel())
                    <article class="pslide" @if($i) aria-hidden="true" inert @endif>
                        <a href="{{ $item->url() }}" class="pslide-media" tabindex="{{ $i ? -1 : 0 }}">
                            @if($saving !== '')<span class="tag">{{ $saving }}</span>@endif
                            @if($item->image)<img src="{{ asset('uploads/'.$item->image) }}" alt="{{ $item->name }}" width="400" height="400" @if($i) loading="lazy" @endif>@endif
                        </a>
                        <div class="pslide-body">
                            <h3><a href="{{ $item->url() }}">{{ trim(\Illuminate\Support\Str::before($item->name, '|')) }}</a></h3>
                            <p class="price"><strong>₹{{ number_format($item->fromPrice()) }}</strong>@if($off > 0)<del>₹{{ number_format($item->mrp()) }}</del>@endif @if($item->volume)<small>{{ $item->volume }}</small>@endif</p>
                            @if($item->inStock())
                                <form method="post" action="{{ route('cart.add') }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $item->id }}">
                                    <button class="btn btn-dark btn-block">Add to cart</button>
                                </form>
                            @else
                                <button class="btn btn-block" disabled>Out of stock</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if($heroProducts->count() > 1)
                <div class="pslide-nav">
                    <button type="button" class="pslide-btn prev" aria-label="Previous product"><x-glyph name="arrow" :size="18" /></button>
                    <div class="pslide-dots">@foreach($heroProducts as $i => $item)<button type="button" aria-label="Show {{ trim(\Illuminate\Support\Str::before($item->name, '|')) }}" @class(['on' => ! $i])></button>@endforeach</div>
                    <button type="button" class="pslide-btn next" aria-label="Next product"><x-glyph name="arrow" :size="18" /></button>
                </div>
            @endif
        </aside>
    @endif
    </div>
@endif

<div class="trust-band"><ul class="wrap trust">
    @if(($free = (float) \App\Models\Setting::get('free_shipping_threshold')) > 0)<li><x-glyph name="truck" :size="24" /> Free shipping over ₹{{ number_format($free) }}</li>@endif
    @if(\App\Models\Setting::get('cod_enabled') === '1')<li><x-glyph name="check" :size="24" /> Cash on delivery</li>@endif
    <li><x-glyph name="leaf" :size="24" /> Ayurvedic formulations</li>
    <li><x-glyph name="shield" :size="24" /> Secure checkout</li>
</ul></div>
