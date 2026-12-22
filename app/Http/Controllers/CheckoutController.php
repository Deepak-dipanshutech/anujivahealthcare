<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\Cart;
use App\Services\Orders;
use App\Services\Razorpay;
use App\Support\Pixel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart, private Orders $orders, private Razorpay $razorpay) {}

    private function methods(): array
    {
        return array_filter([
            'razorpay' => $this->razorpay->enabled() ? 'Pay online (UPI, card, net banking)' : null,
            'cod' => Setting::get('cod_enabled', '0') === '1' ? 'Cash on delivery' : null,
        ]);
    }

    public function show()
    {
        if ($this->cart->lines()->isEmpty()) {
            return redirect()->route('cart');
        }
        if ($problem = $this->cart->stockProblem()) {
            return redirect()->route('cart')->with('error', $problem);
        }
        $methods = $this->methods();
        $last = auth()->user()?->orders()->first();

        return view('checkout', [
            'lines' => $this->cart->lines(),
            'methods' => $methods,
            'totals' => collect($methods)->map(fn ($label, $method) => $this->cart->totals($method))->all(),
            'summary' => $this->cart->totals(array_key_first($methods) ?? 'cod'),
            'last' => $last,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => 'nullable|email|max:150',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'pincode' => ['required', 'regex:/^[1-9]\d{5}$/'],
            'payment_method' => ['required', Rule::in(array_keys($this->methods()))],
        ], [
            'phone.regex' => 'Enter a 10 digit mobile number.',
            'pincode.regex' => 'Enter a 6 digit PIN code.',
        ]);

        $order = $this->orders->place($data, $data['payment_method'], $request->user()?->id);
        $request->session()->push('my_orders', $order->order_number);

        if ($order->payment_method === 'cod') {
            return redirect()->route('order.show', $order->order_number)->with('pixel_event', Pixel::purchase($order->load('items')));
        }

        try {
            $order->update(['razorpay_order_id' => $this->razorpay->createOrder($order->order_number, $order->total_amount)]);
        } catch (\Throwable $e) {
            report($e);
            $order->update(['order_status' => 'cancelled', 'payment_status' => 'failed']);

            return redirect()->route('checkout')->withInput()->with('error', 'The payment service is not responding. Please try again.');
        }

        return redirect()->route('payment.show', $order->order_number);
    }

    public function payment(Request $request, string $number)
    {
        $order = $this->own($request, $number);
        if ($order->payment_status === 'paid' || $order->order_status === 'cancelled' || ! $order->razorpay_order_id) {
            return redirect()->route('order.show', $order->order_number);
        }

        return view('payment', ['order' => $order->load('items.product'), 'key' => $this->razorpay->key(), 'amount' => Razorpay::paise($order->total_amount)]);
    }

    public function verify(Request $request, string $number)
    {
        $order = $this->own($request, $number);
        $data = $request->validate([
            'razorpay_payment_id' => 'required|string|max:60',
            'razorpay_order_id' => 'required|string|max:60',
            'razorpay_signature' => 'required|string|max:200',
        ]);

        $genuine = $data['razorpay_order_id'] === $order->razorpay_order_id
            && $this->razorpay->validPayment($order->razorpay_order_id, $data['razorpay_payment_id'], $data['razorpay_signature']);

        if (! $genuine) {
            return redirect()->route('payment.show', $order->order_number)
                ->with('error', 'We could not verify this payment. If money was debited, contact us with your order number.');
        }

        $this->orders->markPaid($order, $data['razorpay_payment_id']);
        $this->cart->clear();

        return redirect()->route('order.show', $order->order_number)->with('pixel_event', Pixel::purchase($order->load('items')));
    }

    /** Razorpay calls this even if the customer closes the browser after paying. */
    public function webhook(Request $request)
    {
        abort_unless($this->razorpay->validWebhook($request->getContent(), (string) $request->header('X-Razorpay-Signature')), 400);

        $payment = $request->input('payload.payment.entity', []);
        if (in_array($request->input('event'), ['payment.captured', 'order.paid'], true) && ! empty($payment['order_id']) && ! empty($payment['id'])) {
            $order = Order::where('razorpay_order_id', $payment['order_id'])->first();
            if ($order && (int) ($payment['amount'] ?? 0) === Razorpay::paise($order->total_amount)) {
                $this->orders->markPaid($order, $payment['id']);
            }
        }

        return response()->noContent();
    }

    public function order(Request $request, string $number)
    {
        return view('order', ['order' => $this->own($request, $number)->load('items.product')]);
    }

    public function track(Request $request)
    {
        $order = null;
        $notFound = false;
        if ($request->isMethod('post')) {
            $data = $request->validate(['order_number' => 'required|string|max:40', 'phone' => 'required|string|max:20']);
            $phone = substr(preg_replace('/\D/', '', $data['phone']), -10);
            $found = Order::with('items.product')->where('order_number', trim($data['order_number']))->first();
            // Both must match, so an order number alone reveals nothing.
            if ($found && strlen($phone) === 10 && substr(preg_replace('/\D/', '', $found->customer_phone), -10) === $phone) {
                $order = $found;
            }
            $notFound = ! $order;
        }

        return view('track', compact('order', 'notFound'));
    }

    /** An order is visible to the browser that placed it or to its logged in owner. */
    private function own(Request $request, string $number): Order
    {
        $order = Order::where('order_number', $number)->firstOrFail();
        $mine = in_array($number, $request->session()->get('my_orders', []), true)
            || ($request->user() && $order->user_id === $request->user()->id);
        abort_unless($mine, 404);

        return $order;
    }
}
