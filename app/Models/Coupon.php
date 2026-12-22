<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
        'first_order_only' => 'boolean',
    ];

    /**
     * Why the coupon cannot be used now, or null. $buyer says who is buying ('user_id', 'email', 'phone'); a coupon
     * for first orders only needs it, and a visitor who is not signed in is checked again when the order is placed.
     *
     * @param  array{user_id?: ?int, email?: ?string, phone?: ?string}|null  $buyer
     */
    public function problemFor(float $subtotal, ?array $buyer = null): ?string
    {
        return match (true) {
            ! $this->is_active => 'This coupon is not active.',
            $this->starts_at && $this->starts_at->isFuture() => 'This coupon has not started yet.',
            $this->ends_at && $this->ends_at->isPast() => 'This coupon has expired.',
            $this->usage_limit !== null && $this->used_count + $this->held() >= $this->usage_limit => 'This coupon has been fully used.',
            $subtotal < (float) $this->min_order => 'Minimum order for this coupon is ₹'.number_format((float) $this->min_order).'.',
            $this->first_order_only && $buyer !== null && $this->hasOrderedBefore($buyer) => 'This coupon is only for your first order.',
            default => null,
        };
    }

    /** An earlier order that was not cancelled and was not left unpaid: the same account, e-mail address or phone number. */
    private function hasOrderedBefore(array $buyer): bool
    {
        $email = strtolower(trim((string) ($buyer['email'] ?? '')));
        $phone = substr(preg_replace('/\D+/', '', (string) ($buyer['phone'] ?? '')), -10);

        return Order::whereNotIn('order_status', ['cancelled', 'awaiting_payment'])
            ->where(function ($q) use ($buyer, $email, $phone) {
                $q->whereRaw('1 = 0');
                if (! empty($buyer['user_id'])) {
                    $q->orWhere('user_id', $buyer['user_id']);
                }
                if ($email !== '') {
                    $q->orWhereRaw('LOWER(customer_email) = ?', [$email]);
                }
                if (strlen($phone) >= 7) {
                    $q->orWhere('customer_phone', 'like', '%'.$phone);
                }
            })->exists();
    }

    private function held(): int
    {
        return Order::where('coupon_code', $this->code)->where('order_status', 'awaiting_payment')
            ->where('created_at', '>=', now()->subMinutes(30))->count();
    }

    public function discountFor(float $subtotal, ?array $buyer = null): float
    {
        if ($this->problemFor($subtotal, $buyer)) {
            return 0;
        }

        $off = $this->type === 'percent' ? $subtotal * (float) $this->value / 100 : (float) $this->value;
        if ($this->max_discount !== null) {
            $off = min($off, (float) $this->max_discount);
        }

        return round(min($off, $subtotal), 2);
    }
}
