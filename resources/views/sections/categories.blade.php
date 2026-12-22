@if($categories->isNotEmpty())
    <section class="band" data-tabs><div class="wrap">
        <div class="section-head"><div><p class="eyebrow">{{ $section->eyebrow ?: 'Explore the range' }}</p><h2>{{ $section->heading ?: 'Shop our collections' }}</h2></div></div>
        <div class="tabs" role="tablist" data-row>
            {{-- "All" comes first and is open by default: every product, priority ones first. --}}
            <button type="button" role="tab" id="tab-all" aria-controls="panel-all" aria-selected="true">All</button>
            @if($catalog->where('is_combo', true)->isNotEmpty())<button type="button" role="tab" id="tab-combos" aria-controls="panel-combos" aria-selected="false">Combo packs</button>@endif
            @foreach($categories as $c)
                <button type="button" role="tab" id="tab-{{ $c->id }}" aria-controls="panel-{{ $c->id }}" aria-selected="false">{{ $c->name }}</button>
            @endforeach
        </div>
        <div role="tabpanel" id="panel-all" aria-labelledby="tab-all">
            <div class="grid">@foreach($catalog as $product)<x-product-card :product="$product" />@endforeach</div>
            <p class="center"><a class="btn" href="{{ route('shop') }}">View all products</a></p>
        </div>
        @if($catalog->where('is_combo', true)->isNotEmpty())
            <div role="tabpanel" id="panel-combos" aria-labelledby="tab-combos" hidden>
                <div class="grid">@foreach($catalog->where('is_combo', true) as $product)<x-product-card :product="$product" />@endforeach</div>
                <p class="center"><a class="btn" href="{{ route('combos') }}">View all combo packs</a></p>
            </div>
        @endif
        @foreach($categories as $c)
            <div role="tabpanel" id="panel-{{ $c->id }}" aria-labelledby="tab-{{ $c->id }}" hidden>
                <div class="grid">@foreach($c->products->take(4) as $product)<x-product-card :product="$product" />@endforeach</div>
                <p class="center"><a class="btn" href="{{ route('category', $c->slug) }}">View all in {{ $c->name }}</a></p>
            </div>
        @endforeach
    </div></section>
@endif
