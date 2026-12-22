<p>Hello {{ $order->customer_name }},</p>
<p>We have received your order <strong>{{ $order->order_number }}</strong>.</p>
<table cellpadding="6">
    @foreach($order->items as $item)
        <tr><td>{{ $item->product_name }}@if($item->pack_label) ({{ $item->pack_label }})@endif × {{ $item->quantity }}</td><td align="right">{{ $item->total_price > 0 ? '₹'.number_format($item->total_price) : 'Free' }}</td></tr>
    @endforeach
    <tr><td><strong>Total</strong></td><td align="right"><strong>₹{{ number_format($order->total_amount) }}</strong></td></tr>
</table>
<p>Payment: {{ $order->payment_method === 'cod' ? 'Cash on delivery' : 'Paid online' }}<br>
Deliver to: {{ $order->shipping_address }}, {{ $order->city }}, {{ $order->state }} - {{ $order->postal_code }}</p>
<p>Track your order: <a href="{{ route('track') }}">{{ route('track') }}</a></p>
