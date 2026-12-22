<p>Hello {{ $order->customer_name }},</p>
<p>Your order <strong>{{ $order->order_number }}</strong> is now <strong>{{ strtolower(\App\Models\Order::STATUSES[$order->order_status] ?? $order->order_status) }}</strong>.</p>
@if($order->tracking_note)<p>{{ $order->tracking_note }}</p>@endif
<p>Track your order: <a href="{{ route('track') }}">{{ route('track') }}</a></p>
