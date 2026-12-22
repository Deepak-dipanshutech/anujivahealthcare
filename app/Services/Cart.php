<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Session cart. Only ids and quantities are stored; every price is read from the
 * database each time, so nothing the browser sends can change an amount.
 */
class Cart
{
    public const MAX_QTY = 20;

    private const KEY = 'cart';

    private const COUPON = 'coupon';

    /** A free gift once the products come to this much (before any coupon). Fixed here, not an admin setting. */
    public const GIFT_FROM = 999;

    public const GIFT_SLUG = 'anujiva-smile-care-herbal-toothpaste';

    private ?Collection $lines = null;

    /** @return array<string, int> "productId:packId" => quantity */
    private function raw(): array
    {
        return session(self::KEY, []);
    }

    private function save(array $items): void
    {
        session([self::KEY => $items]);
        $this->lines = null;
    }

    public function add(Product $product, ?int $packId, int $qty = 1): void
    {
        $key = $product->id.':'.($packId ?: 0);
        $items = $this->raw();
        $items[$key] = max(1, min(self::MAX_QTY, ($items[$key] ?? 0) + $qty));
        $this->save($items);
    }

    public function update(string $key, int $qty): void
    {
        $items = $this->raw();
        if (! isset($items[$key])) {
            return;
        }
        if ($qty < 1) {
            unset($items[$key]);
        } else {
            $items[$key] = min(self::MAX_QTY, $qty);
        }
        $this->save($items);
    }

    public function clear(): void
    {
        session()->forget([self::KEY, self::COUPON]);
        $this->lines = null;
    }

    public function count(): int
    {
        return (int) array_sum($this->raw());
    }

    /** Priced cart lines. Lines whose product or pack is gone are dropped. */
    public function lines(): Collection
    {
        if ($this->lines !== null) {
            return $this->lines;
        }

        $items = $this->raw();
        $ids = array_map(fn ($key) => (int) explode(':', $key)[0], array_keys($items));
        $products = Product::active()->with('activePacks')->findMany($ids)->keyBy('id');

        $lines = collect();
        $keep = [];
        foreach ($items as $key => $qty) {
            [$productId, $packId] = array_map('intval', explode(':', $key));
            $product = $products->get($productId);
            if (! $product) {
                continue;
            }
            $pack = $packId ? $product->activePacks->firstWhere('id', $packId) : null;
            if ($packId ? ! $pack : $product->activePacks->isNotEmpty()) {
                continue;
            }
            $unit = $pack ? (float) $pack->price : $product->unitPrice();
            $units = $pack ? $pack->units : 1;
            $keep[$key] = $qty;
            $lines->push((object) [
                'key' => $key,
                'product' => $product,
                'pack' => $pack,
                'units' => $units,
                'quantity' => $qty,
                'unit_price' => $unit,
                // Struck-through price on the cart page; same rule as Product::mrp().
                'mrp' => $pack ? max((float) $pack->regular_price, $units * (float) $product->price) : max((float) $product->price, $unit),
                'total' => round($unit * $qty, 2),
                'in_stock' => $product->stock >= $units * $qty,
            ]);
        }

        if (count($keep) !== count($items)) {
            session([self::KEY => $keep]);
        }

        return $this->lines = $lines;
    }

    /** Null when every line can be supplied, otherwise a message for the customer. */
    public function stockProblem(): ?string
    {
        foreach ($this->lines()->groupBy(fn ($l) => $l->product->id) as $lines) {
            $product = $lines->first()->product;
            if ($lines->sum(fn ($l) => $l->units * $l->quantity) > $product->stock) {
                return $product->stock > 0
                    ? "Only {$product->stock} left of {$product->name}."
                    : "{$product->name} is out of stock.";
            }
        }

        return null;
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum('total'), 2);
    }

    public function setCoupon(?string $code): void
    {
        $code ? session([self::COUPON => strtoupper(trim($code))]) : session()->forget(self::COUPON);
    }

    public function coupon(): ?Coupon
    {
        $code = session(self::COUPON);

        return $code ? Coupon::where('code', $code)->first() : null;
    }

    /** The gift product, whether or not the cart has earned it yet (null when it is not on sale). */
    public function giftProduct(): ?Product
    {
        return Product::active()->where('slug', self::GIFT_SLUG)->first();
    }

    /** The free gift this cart has earned: the cart reached GIFT_FROM and one unit is left after the products bought. */
    public function gift(): ?Product
    {
        if ($this->subtotal() < self::GIFT_FROM || ! ($gift = $this->giftProduct())) {
            return null;
        }
        $bought = $this->lines()->where('product.id', $gift->id)->sum(fn ($l) => $l->units * $l->quantity);

        return $gift->stock - $bought >= 1 ? $gift : null;
    }

    /** Who is buying, as far as the site knows: the signed-in customer (a guest is only known once the order form is sent). */
    public function buyer(): ?array
    {
        $user = auth()->user();

        return $user ? ['user_id' => $user->id, 'email' => $user->email, 'phone' => $user->phone] : null;
    }

    /** @return array{subtotal: float, coupon_discount: float, prepaid_discount: float, discount: float, shipping: float, cod_fee: float, total: float, coupon_code: ?string} */
    public function totals(string $method = 'cod'): array
    {
        $subtotal = $this->subtotal();
        $coupon = $this->coupon();
        $couponOff = $coupon ? $coupon->discountFor($subtotal, $this->buyer()) : 0.0;

        $prepaidPercent = min(90, max(0, (float) Setting::get('prepaid_discount_percent', 0)));
        $prepaidOff = $method === 'razorpay' ? round(($subtotal - $couponOff) * $prepaidPercent / 100) : 0.0;

        $threshold = (float) Setting::get('free_shipping_threshold', 0);
        $shipping = $subtotal <= 0 || ($threshold > 0 && $subtotal >= $threshold) ? 0.0 : (float) Setting::get('shipping_fee', 0);
        $codFee = $method === 'cod' && $subtotal > 0 ? (float) Setting::get('cod_fee', 0) : 0.0;

        return [
            'subtotal' => $subtotal,
            'coupon_discount' => (float) $couponOff,
            'prepaid_discount' => (float) $prepaidOff,
            'discount' => round($couponOff + $prepaidOff, 2),
            'shipping' => $shipping,
            'cod_fee' => $codFee,
            'total' => round($subtotal - $couponOff - $prepaidOff + $shipping + $codFee, 2),
            'coupon_code' => $couponOff > 0 ? $coupon->code : null,
        ];
    }
}
