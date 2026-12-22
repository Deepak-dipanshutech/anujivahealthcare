<ul class="checkout-items">
    @foreach($order->items as $item)
        <li>
            <span class="checkout-thumb">@if($item->product?->image)<img src="{{ asset('uploads/'.$item->product->image) }}" alt="">@endif<b>{{ $item->quantity }}</b></span>
            <span>{{ $item->product_name }}@if($item->pack_label)<small>{{ $item->pack_label }}</small>@endif<span class="sr-only">, quantity {{ $item->quantity }}</span></span>
            <strong>{{ $item->total_price > 0 ? '₹'.number_format($item->total_price) : 'Free' }}</strong>
        </li>
    @endforeach
</ul>
