@extends('layouts.app')

@section('title', ($combo ? 'Combo packs' : ($category?->name ?? ($search !== '' ? "Search: $search" : 'Shop all products'))).' | '.$siteName)
@section('description', $category?->description ?: 'Browse Ayurvedic juices, capsules and wellness products.')

@section('content')
@php($filtered = $stock || $min !== null || $max !== null)
<div class="wrap block">
    <h1 class="catalog-title">{{ $combo ? 'Combo packs' : ($category?->name ?? ($search !== '' ? "Results for “{$search}”" : 'All products')) }}</h1>
    <div class="catalog-bar">
        <label>Sort by:
            <select name="sort" form="catalog-filters" data-autosubmit>
                <option value="">Featured</option>
                <option value="new" @selected($sort === 'new')>Newest</option>
                <option value="price_low" @selected($sort === 'price_low')>Price: low to high</option>
                <option value="price_high" @selected($sort === 'price_high')>Price: high to low</option>
            </select>
        </label>
        <noscript><button class="btn" form="catalog-filters">Apply</button></noscript>
        <span>{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</span>
    </div>
    <div class="catalog">
        <form id="catalog-filters" class="filters" method="get" action="{{ url()->current() }}" aria-label="Filters">
            @if($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
            <p class="filters-head">Filter:
                @if($filtered)<a href="{{ url()->current().($search !== '' ? '?q='.urlencode($search) : '') }}">Clear all</a>@endif
            </p>
            <details class="filter filter-categories" open>
                <summary>Categories</summary>
                <div class="chips" data-row>
                    <a href="{{ route('shop') }}" @class(['on' => ! $category && ! $combo])>All</a>
                    @if($hasCombos)<a href="{{ route('combos') }}" @class(['on' => $combo])>Combo packs</a>@endif
                    @foreach($categories as $c)<a href="{{ route('category', $c->slug) }}" @class(['on' => $category?->id === $c->id])>{{ $c->name }}</a>@endforeach
                </div>
            </details>
            <details class="filter" open @if(! $stock) data-fold @endif>
                <summary>Availability</summary>
                <div class="filter-body">
                    @foreach(['in' => 'In stock', 'out' => 'Out of stock'] as $value => $label)
                        <label class="check">
                            <input type="checkbox" name="stock[]" value="{{ $value }}" data-autosubmit @checked(in_array($value, $stock)) @disabled(! $counts[$value] && ! in_array($value, $stock))>
                            {{ $label }} ({{ $counts[$value] }})
                        </label>
                    @endforeach
                </div>
            </details>
            <details class="filter" @if($min !== null || $max !== null) open @endif>
                <summary>Price</summary>
                <div class="filter-body">
                    <p>The highest price is ₹{{ number_format($highest) }}</p>
                    <div class="price-range">
                        <label>From <span>₹<input type="number" name="min" min="0" inputmode="numeric" value="{{ $min }}" placeholder="0"></span></label>
                        <label>To <span>₹<input type="number" name="max" min="0" inputmode="numeric" value="{{ $max }}" placeholder="{{ $highest }}"></span></label>
                    </div>
                    <button class="btn btn-green">Apply</button>
                </div>
            </details>
        </form>
        <div class="results">
            @if($products->isEmpty())
                <p class="empty">No products found. <a href="{{ route('shop') }}">See all products</a></p>
            @else
                <div class="grid">@foreach($products as $product)<x-product-card :product="$product" />@endforeach</div>
                {{ $products->links() }}
            @endif
        </div>
    </div>
</div>
@endsection
