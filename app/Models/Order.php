<?php

namespace App\Models;

use App\Mail\OrderStatusChanged;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

class Order extends Model
{
    public const STATUSES = [
        'awaiting_payment' => 'Awaiting payment',
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const PAYMENT_STATUSES = [
        'pending' => 'Pending',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'cod_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'stock_deducted' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        // Keeps stock and the customer in step with changes made in the admin panel.
        static::updated(function (Order $order) {
            $statusChanged = $order->wasChanged('order_status');
            $was = $order->getOriginal('order_status');

            if ($statusChanged && $order->order_status === 'cancelled') {
                $order->returnStock();
            } elseif (($statusChanged && in_array($was, ['cancelled', 'awaiting_payment'], true) && $order->isLive())
                || ($order->wasChanged('payment_status') && $order->payment_status === 'paid' && $order->payment_method === 'razorpay' && $order->order_status !== 'cancelled')) {
                $order->takeStock();
            }

            // An unfinished online payment being cancelled is not news to the customer.
            if ($statusChanged && $was !== 'awaiting_payment' && $order->customer_email
                && in_array($order->order_status, ['shipped', 'delivered', 'cancelled'], true)) {
                dispatch(function () use ($order) {
                    try {
                        Mail::to($order->customer_email)->send(new OrderStatusChanged($order));
                    } catch (\Throwable $e) {
                        report($e);
                    }
                })->afterResponse();
            }
        });
    }

    /** An order that should be holding stock: not cancelled, and either COD or paid. */
    public function isLive(): bool
    {
        return ! in_array($this->order_status, ['cancelled', 'awaiting_payment'], true)
            && ($this->payment_method === 'cod' || $this->payment_status === 'paid');
    }

    public function takeStock(): void
    {
        if ($this->stock_deducted) {
            return;
        }
        foreach ($this->items()->get() as $item) {
            Product::whereKey($item->product_id)->decrement('stock', $item->quantity * $item->units_per_pack);
        }
        $this->forceFill(['stock_deducted' => true])->saveQuietly();
    }

    public function returnStock(): void
    {
        if (! $this->stock_deducted) {
            return;
        }
        foreach ($this->items()->get() as $item) {
            Product::whereKey($item->product_id)->increment('stock', $item->quantity * $item->units_per_pack);
        }
        $this->forceFill(['stock_deducted' => false])->saveQuietly();
    }
}
