@if($newArrivals->isNotEmpty())
    <section class="band"><div class="wrap">
        @include('partials.head', ['link' => route('shop', ['sort' => 'new'])])
        <div class="grid">@foreach($newArrivals as $product)<x-product-card :product="$product" />@endforeach</div>
    </div></section>
@endif
