<dl>
    <dt>Subtotal</dt><dd>₹{{ number_format($order->subtotal) }}</dd>
    @if($order->discount_amount > 0)<dt>Discount</dt><dd class="minus">−₹{{ number_format($order->discount_amount) }}</dd>@endif
    <dt>Shipping</dt><dd>{{ $order->shipping_cost > 0 ? '₹'.number_format($order->shipping_cost) : 'Free' }}</dd>
    @if($order->cod_fee > 0)<dt>COD fee</dt><dd>₹{{ number_format($order->cod_fee) }}</dd>@endif
    <dt class="total">Total</dt><dd class="total">₹{{ number_format($order->total_amount) }}</dd>
</dl>
