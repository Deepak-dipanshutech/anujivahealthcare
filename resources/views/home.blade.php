@extends('layouts.app')

@section('content')
    <h1 class="sr-only">{{ $siteName }} — Ayurvedic wellness products</h1>
    @foreach($sections as $section)
        @includeIf('sections.'.$section->key)
    @endforeach
    @include('partials.marketplaces')
    {{-- Offer popup: the image set in admin, Settings. site.js opens it on every load. --}}
    @if($offer = \App\Models\Setting::get('offer_popup'))
        <dialog class="offer-pop" aria-label="Offer">
            <button type="button" class="offer-close" aria-label="Close offer"><x-glyph name="close" :size="22" /></button>
            <a href="{{ route('shop') }}"><img src="{{ asset('uploads/'.$offer) }}" alt="Current offer: shop now" loading="lazy"></a>
        </dialog>
    @endif
    {{-- Stays on screen while scrolling, like the WhatsApp button on the other side --}}
    <a class="deal-badge" href="{{ route('shop') }}" aria-label="Up to 35% off, shop now"><strong>Up to 35% OFF</strong></a>
@endsection
