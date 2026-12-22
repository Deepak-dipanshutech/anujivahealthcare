@php($cancelled = $order->order_status === 'cancelled')
<span class="pill{{ $cancelled ? ' pill-bad' : '' }}">{{ \App\Models\Order::STATUSES[$order->order_status] ?? $order->order_status }}</span>
{{-- Nothing is owed on a cancelled order, so "Payment: Pending" would only confuse --}}
@unless($cancelled && $order->payment_status === 'pending')
    <span class="pill">Payment: {{ \App\Models\Order::PAYMENT_STATUSES[$order->payment_status] ?? $order->payment_status }}</span>
@endunless
