<?php

namespace App\Services;

use App\Mail\OrderPlaced;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Orders
{
    public function __construct(private Cart $cart) {}

    /** Creates the order from the current cart. COD orders take stock now, online ones when paid. */
    public function place(array $data, string $method, ?int $userId): Order
    {
        $order = DB::transaction(function () use ($data, $method, $userId) {
            $lines = $this->cart->lines();
            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }
            // Lock the rows so two buyers cannot both take the last unit.
            $stock = Product::whereIn('id', $lines->pluck('product.id'))->lockForUpdate()->pluck('stock', 'id');
            foreach ($lines->groupBy(fn ($l) => $l->product->id) as $id => $group) {
                if ($group->sum(fn ($l) => $l->units * $l->quantity) > ($stock[$id] ?? 0)) {
                    throw ValidationException::withMessages(['cart' => "Not enough stock for {$group->first()->product->name}."]);
                }
            }

            // The free gift is checked again under the lock: it must still be in stock after what is bought.
            $gift = $this->cart->gift();
            if ($gift) {
                $left = (int) Product::whereKey($gift->id)->lockForUpdate()->value('stock');
                $bought = $lines->where('product.id', $gift->id)->sum(fn ($l) => $l->units * $l->quantity);
                $gift = $left - $bought >= 1 ? $gift : null;
            }

            // A guest's e-mail and phone are known only now: a first-order coupon is checked against them.
            $coupon = $this->cart->coupon();
            if ($coupon && $problem = $coupon->problemFor($this->cart->subtotal(), ['user_id' => $userId, 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null])) {
                $this->cart->setCoupon(null);
                throw ValidationException::withMessages(['cart' => $problem.' The coupon was removed; you can place the order without it.']);
            }

            $totals = $this->cart->totals($method);
            if ($totals['total'] <= 0) {
                throw ValidationException::withMessages(['cart' => 'Order total must be more than zero.']);
            }

            $order = Order::create([
                'order_number' => 'ANV-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $userId,
                'customer_name' => $data['name'],
                'customer_email' => $data['email'] ?? null,
                'customer_phone' => $data['phone'],
                'shipping_address' => $data['address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'postal_code' => $data['pincode'],
                'subtotal' => $totals['subtotal'],
                'shipping_cost' => $totals['shipping'],
                'cod_fee' => $totals['cod_fee'],
                'discount_amount' => $totals['discount'],
                'total_amount' => $totals['total'],
                'coupon_code' => $totals['coupon_code'],
                'payment_method' => $method,
                'payment_status' => 'pending',
                'order_status' => $method === 'cod' ? 'pending' : 'awaiting_payment',
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'product_name' => $line->product->name,
                    'product_volume' => $line->product->volume,
                    'pack_label' => $line->pack?->label,
                    'units_per_pack' => $line->units,
                    'unit_price' => $line->unit_price,
                    'quantity' => $line->quantity,
                    'total_price' => $line->total,
                ]);
            }

            if ($gift) {
                $order->items()->create([
                    'product_id' => $gift->id,
                    'product_name' => $gift->name,
                    'product_volume' => $gift->volume,
                    'pack_label' => 'Free gift',
                    'units_per_pack' => 1,
                    'unit_price' => 0,
                    'quantity' => 1,
                    'total_price' => 0,
                ]);
            }

            if ($method === 'cod') {
                $this->confirmed($order);
            }

            return $order;
        });

        if ($method === 'cod') {
            $this->cart->clear();
            $this->notify($order);
        }

        return $order;
    }

    /** Safe to call twice: the browser callback and the webhook both arrive. */
    public function markPaid(Order $order, string $paymentId): Order
    {
        $justPaid = DB::transaction(function () use ($order, $paymentId) {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->payment_status === 'paid') {
                return false;
            }
            if ($locked->order_status === 'cancelled') {
                $locked->update(['payment_status' => 'paid', 'razorpay_payment_id' => $paymentId]);

                return false;
            }
            $locked->update([
                'payment_status' => 'paid',
                'razorpay_payment_id' => $paymentId,
                'order_status' => $locked->order_status === 'awaiting_payment' ? 'confirmed' : $locked->order_status,
            ]);
            $this->confirmed($locked);

            return true;
        });

        $order->refresh();
        if ($justPaid) {
            $this->notify($order);
        }

        return $order;
    }

    private function confirmed(Order $order): void
    {
        $order->takeStock();
        if ($order->coupon_code) {
            Coupon::where('code', $order->coupon_code)->increment('used_count');
        }
    }

    private function notify(Order $order): void
    {
        if (! $order->customer_email) {
            return;
        }
        // Sent after the page is returned, so a slow or broken mail server never blocks checkout.
        dispatch(function () use ($order) {
            try {
                Mail::to($order->customer_email)->send(new OrderPlaced($order));
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }
}
