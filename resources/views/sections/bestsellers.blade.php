@if($bestsellers->isNotEmpty())
    <section class="band"><div class="wrap">
        @include('partials.head', ['link' => route('shop')])
        <div class="grid">@foreach($bestsellers as $product)<x-product-card :product="$product" />@endforeach</div>
    </div></section>
@endif
