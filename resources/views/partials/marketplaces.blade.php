{{-- Fixed on purpose, not an admin section. Put each store's page address in 'url'; a card without one is not a link. --}}
@php($stores = [
    ['key' => 'amazon', 'name' => 'Amazon', 'url' => 'https://www.amazon.in/s?k=AnuJiva&ref=bl_dp_s_web_0'],
    ['key' => 'flipkart', 'name' => 'Flipkart', 'url' => null],
])
<section class="band market-band">
    <div class="wrap">
        <div class="market">
            <div class="market-copy">
                <p class="eyebrow">Shop anywhere</p>
                <h2>Also available on Amazon &amp; Flipkart</h2>
                <p>Prefer your usual marketplace? You can find Anujiva Healthcare there too.</p>
            </div>
            <ul class="market-stores">
                @foreach($stores as $store)
                    <li>
                        @if($store['url'])<a class="market-card {{ $store['key'] }}" href="{{ $store['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Anujiva on {{ $store['name'] }} (opens in a new tab)">@else<div class="market-card {{ $store['key'] }}">@endif
                            <small>Available on</small>
                            <strong class="market-name">{{ $store['name'] }}</strong>
                            @if($store['url'])<span class="market-go">Shop now <x-glyph name="arrow" :size="17" /></span>@endif
                        @if($store['url'])</a>@else</div>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
