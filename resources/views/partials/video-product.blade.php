{{-- The product card floating over the video in the popup. Its photo and name open the product page. --}}
<a class="vp-media" href="{{ $product->url() }}" tabindex="-1" aria-hidden="true">@if($product->image)<img src="{{ asset('uploads/'.$product->image) }}" alt="">@endif</a>
<div class="vp-info">
    <a class="vp-name" href="{{ $product->url() }}">{{ $product->name }}</a>
    <small>{{ $product->priceRange() }}</small>
</div>
@if($product->inStock())
    <form method="post" action="{{ route('cart.add') }}">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button class="btn btn-green" aria-label="Add {{ $product->name }} to cart"><x-glyph name="cart" :size="17" /> Add</button>
    </form>
@else
    <button class="btn" disabled>Out of stock</button>
@endif
