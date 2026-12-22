@php
    $flow = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
    $at = array_search($order->order_status, array_keys($flow), true);
@endphp
@if($at !== false)
    <ol class="order-track" aria-label="Order status">
        @foreach(array_values($flow) as $i => $label)
            <li @class(['done' => $i <= $at, 'now' => $i === $at]) @if($i === $at) aria-current="step" @endif>
                <span aria-hidden="true">@if($i <= $at)<x-glyph name="check" :size="16" />@endif</span>{{ $label }}
            </li>
        @endforeach
    </ol>
@endif
@if($order->tracking_note)<p class="flash ok">{{ $order->tracking_note }}</p>@endif
