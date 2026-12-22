@extends('layouts.app')

@section('title', 'Payment | '.$siteName)

@section('content')
<div class="wrap block pay-page">
    <div class="order-hero">
        <span class="order-badge wait"><x-glyph name="shield" :size="34" /></span>
        <h1>Complete your payment</h1>
        <p>Order <strong>{{ $order->order_number }}</strong> is confirmed once the payment goes through.</p>
    </div>

    <section class="step-card pay-box">
        <p class="pay-amount"><span>Amount to pay</span><strong>₹{{ number_format($order->total_amount) }}</strong></p>
        <button type="button" class="btn btn-green btn-block" id="pay">Pay now <x-glyph name="arrow" :size="18" /></button>
        <p class="pay-note" id="pay-note" role="status">UPI, card or net banking, handled securely by Razorpay.</p>
    </section>

    <section class="step-card">
        <h2>Your order</h2>
        @include('partials.order-items')
        <div class="pay-totals">@include('partials.order-totals')</div>
    </section>

    <form method="post" action="{{ route('payment.verify', $order->order_number) }}" id="paid">
        @csrf
        <input type="hidden" name="razorpay_payment_id">
        <input type="hidden" name="razorpay_order_id">
        <input type="hidden" name="razorpay_signature">
    </form>
</div>
@php($options = [
    'key' => $key, 'amount' => $amount, 'currency' => 'INR', 'name' => $siteName,
    'order_id' => $order->razorpay_order_id, 'description' => $order->order_number,
    'prefill' => ['name' => $order->customer_name, 'email' => $order->customer_email, 'contact' => $order->customer_phone],
    'theme' => ['color' => '#14532d'],
])
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
    var options = {{ Js::from($options) }};
    var note = document.getElementById('pay-note');
    options.handler = function (response) {
        var form = document.getElementById('paid');
        Object.keys(response).forEach(function (k) { if (form.elements[k]) form.elements[k].value = response[k]; });
        note.textContent = 'Payment received. Confirming your order…';
        document.getElementById('pay').disabled = true;
        form.submit();
    };
    options.modal = { ondismiss: function () { note.textContent = 'Payment not completed. Press Pay now to try again.'; } };
    function open() {
        if (!window.Razorpay) {
            note.textContent = 'The payment window could not load. Check your connection and refresh this page.';
            return;
        }
        new Razorpay(options).open();
    }
    document.getElementById('pay').addEventListener('click', open);
    if (window.Razorpay) open();
})();
</script>
@endsection
