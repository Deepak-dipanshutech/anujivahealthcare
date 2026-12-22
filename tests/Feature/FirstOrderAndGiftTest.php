<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Services\Cart;
use Tests\ShopTestCase;

class FirstOrderAndGiftTest extends ShopTestCase
{
    private function address(array $extra = []): array
    {
        return $extra + [
            'name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9876543210', 'address' => '1 Test Street', 'city' => 'Noida',
            'state' => 'Uttar Pradesh', 'pincode' => '201301', 'payment_method' => 'cod',
        ];
    }

    private function firstOrderCoupon(): Coupon
    {
        return Coupon::create(['code' => 'FIRST10', 'type' => 'percent', 'value' => 10, 'first_order_only' => true, 'is_active' => true]);
    }

    private function gift(array $extra = [])
    {
        return $this->product($extra + ['name' => 'Smile Care Toothpaste', 'slug' => Cart::GIFT_SLUG, 'sale_price' => 99, 'price' => 120, 'stock' => 5]);
    }

    public function test_first_order_coupon_takes_10_percent_off_a_new_customers_order(): void
    {
        $this->firstOrderCoupon();
        $product = $this->product(['sale_price' => 1000, 'price' => 1200]);

        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->post('/cart/coupon', ['code' => 'first10'])->assertSessionHas('success');
        $this->post('/checkout', $this->address());

        $order = Order::firstOrFail();
        $this->assertSame('100.00', $order->discount_amount);
        $this->assertSame('900.00', $order->total_amount);
        $this->assertSame('FIRST10', $order->coupon_code);
    }

    public function test_first_order_coupon_is_refused_to_a_signed_in_customer_with_an_earlier_order(): void
    {
        $this->firstOrderCoupon();
        $user = $this->customer();
        $product = $this->product(['sale_price' => 1000, 'price' => 1200]);
        $this->order($product, ['user_id' => $user->id, 'order_status' => 'confirmed']);

        $this->actingAs($user)->post('/cart/add', ['product_id' => $product->id]);
        $this->actingAs($user)->post('/cart/coupon', ['code' => 'FIRST10'])->assertSessionHas('error', 'This coupon is only for your first order.');
    }

    public function test_a_guest_is_checked_by_phone_and_email_when_the_order_is_placed(): void
    {
        $this->firstOrderCoupon();
        $product = $this->product(['sale_price' => 1000, 'price' => 1200, 'stock' => 20]);
        $this->order($product, ['customer_phone' => '9876543210', 'order_status' => 'delivered']);

        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->post('/cart/coupon', ['code' => 'FIRST10'])->assertSessionHas('success');
        $this->post('/checkout', $this->address())->assertSessionHasErrors('cart');

        $this->assertSame(1, Order::count(), 'only the earlier order exists');
        $this->post('/checkout', $this->address())->assertRedirect();
        $this->assertSame('0.00', Order::latest('id')->first()->discount_amount, 'placed again without the coupon');
    }

    public function test_a_cancelled_or_unpaid_earlier_order_does_not_count(): void
    {
        $coupon = $this->firstOrderCoupon();
        $product = $this->product();
        $this->order($product, ['customer_email' => 'asha@example.test', 'order_status' => 'cancelled']);
        $this->order($product, ['customer_email' => 'asha@example.test', 'order_status' => 'awaiting_payment']);

        $this->assertNull($coupon->problemFor(500, ['email' => 'ASHA@example.test']));
    }

    public function test_a_gift_is_added_at_999_and_taken_from_stock(): void
    {
        $gift = $this->gift();
        $product = $this->product(['sale_price' => 999, 'price' => 1800]);

        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->get('/cart')->assertSee('Free gift')->assertSee('Smile Care Toothpaste')->assertSee('<del class="gift-was">₹120</del> Free', false);
        $this->post('/checkout', $this->address());

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('999.00', $order->subtotal);
        $this->assertCount(2, $order->items);
        $line = $order->items->firstWhere('product_id', $gift->id);
        $this->assertSame('0.00', $line->total_price);
        $this->assertSame('Free gift', $line->pack_label);
        $this->assertSame(4, $gift->fresh()->stock);

        $order->update(['order_status' => 'cancelled']);
        $this->assertSame(5, $gift->fresh()->stock, 'cancel returns the gift');
    }

    public function test_no_gift_below_999_and_the_cart_says_how_much_is_missing(): void
    {
        $this->gift();
        $product = $this->product(['sale_price' => 998, 'price' => 1800]);

        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->get('/cart')->assertDontSee('Free gift')->assertSee('more to get a free', false)->assertSee('₹1</strong>', false);
        $this->post('/checkout', $this->address());

        $this->assertCount(1, Order::firstOrFail()->items);
    }

    public function test_no_gift_when_it_is_out_of_stock_or_the_last_one_is_being_bought(): void
    {
        $gift = $this->gift(['stock' => 0]);
        $product = $this->product(['sale_price' => 1600, 'price' => 1800]);
        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->post('/checkout', $this->address());
        $this->assertCount(1, Order::firstOrFail()->items);

        $gift->update(['stock' => 1]);
        $this->post('/cart/add', ['product_id' => $gift->id, 'quantity' => 1]);
        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->post('/checkout', $this->address());
        $this->assertSame(0, $gift->fresh()->stock);
        $this->assertSame(1, Order::latest('id')->first()->items->where('product_id', $gift->id)->count(), 'only the bought unit, no gift');
    }

    public function test_the_gift_is_counted_on_the_product_total_not_the_coupon_total(): void
    {
        $this->gift();
        $this->firstOrderCoupon();
        $product = $this->product(['sale_price' => 999, 'price' => 1800]);

        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->post('/cart/coupon', ['code' => 'FIRST10']);
        $this->post('/checkout', $this->address());

        $order = Order::with('items')->firstOrFail();
        $this->assertCount(2, $order->items);
        $this->assertSame('99.90', $order->discount_amount);
    }
}
