@props(['product'])
{{-- Each size is its own card, showing its size; with Product::MERGE_SIZES_IN_LISTS on, sizes are one card priced from the cheapest. --}}
@php($sizes = \App\Models\Product::MERGE_SIZES_IN_LISTS && $product->hasVariants() ? $product->variants : collect())
@php($shown = $sizes->isNotEmpty() ? $sizes->sortBy(fn ($size) => $size->fromPrice())->first() : $product)
@php($off = $shown->discountPercent())
@php($saving = $shown->savingLabel())
@php($second = $product->images->pluck('path')->first(fn ($path) => $path && $path !== $product->image))
<article class="card">
    <a href="{{ $product->url() }}" class="card-media">
        @if($saving !== '')<span class="tag">{{ $saving }}</span>@endif
        @if($product->image)<img src="{{ asset('uploads/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" width="400" height="400">@endif
        @if($product->image && $second)<img class="card-alt" src="{{ asset('uploads/'.$second) }}" alt="" loading="lazy" width="400" height="400">@endif
    </a>
    <div class="card-body">
        <h3><a href="{{ $product->url() }}">{{ $product->name }}</a></h3>
        @if($product->reviews->isNotEmpty())<x-stars :rating="$product->reviews->avg('rating')" :count="$product->reviews->count()" />@endif
        <p class="price">
            @if($sizes->isNotEmpty())<small class="from">From</small>@endif
            <strong>₹{{ number_format($shown->fromPrice()) }}</strong>
            @if($off > 0)<del>₹{{ number_format($shown->mrp()) }}</del>@endif
        </p>
        @if($sizes->isNotEmpty())
            <p class="pack-note sizes-note">{{ $sizes->pluck('volume')->filter()->implode(' · ') }}</p>
        @elseif($product->hasVariants() && $product->volume)
            <p class="pack-note sizes-note">{{ $product->volume }}</p>
        @endif
        @if($sizes->isEmpty() && $product->activePacks->count() > 1)
            <p class="pack-note">{{ $product->activePacks->count() }} pack options</p>
        @endif
        @if($product->inStock())
            <form method="post" action="{{ route('cart.add') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <button class="btn btn-dark btn-block">Add to cart</button>
            </form>
        @else
            <button class="btn btn-block" disabled>Out of stock</button>
        @endif
    </div>
</article>
