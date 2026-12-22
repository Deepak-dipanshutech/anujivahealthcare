<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Tests\ShopTestCase;

class ShopTest extends ShopTestCase
{
    private function address(array $extra = []): array
    {
        return $extra + [
            'name' => 'Asha', 'phone' => '9876543210', 'address' => '1 Test Street', 'city' => 'Noida',
            'state' => 'Uttar Pradesh', 'pincode' => '201301', 'payment_method' => 'cod',
        ];
    }

    public function test_public_pages_render(): void
    {
        $product = $this->product([], [1 => 500, 2 => 900]);
        Page::create(['slug' => 'about-us', 'title' => 'About', 'body' => '<p>Hi</p>']);

        foreach (['/', '/shop', '/shop?q=juice&sort=price_low', $product->url(), '/cart', '/login', '/register',
            '/forgot-password', '/track-order', '/contact-us', '/consultation', '/about-us', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/no-such-page')->assertNotFound();
        $this->get('/product-detail.php?id='.$product->id)->assertRedirect($product->url());
    }

    public function test_price_comes_from_the_database_not_the_browser(): void
    {
        $product = $this->product([], [1 => 500, 2 => 900]);
        $pack = $product->packs()->where('units', 2)->first();

        $this->post('/cart/add', ['product_id' => $product->id, 'pack_id' => $pack->id, 'price' => 1, 'quantity' => 1]);
        $this->post('/checkout', $this->address(['total' => 1]))->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('900.00', $order->subtotal);
        $this->assertSame('120.00', $order->shipping_cost);
        $this->assertSame('1020.00', $order->total_amount);
        $this->assertSame(8, $product->fresh()->stock, 'a 2 unit pack takes 2 from stock');
        $this->get('/order/'.$order->order_number)->assertOk()->assertSee($order->order_number);
    }

    public function test_free_shipping_and_coupon(): void
    {
        $product = $this->product(['sale_price' => 1000, 'price' => 1200]);
        Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'max_discount' => 50]);

        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->post('/cart/coupon', ['code' => 'save10']);
        $this->post('/checkout', $this->address());

        $order = Order::firstOrFail();
        $this->assertSame('50.00', $order->discount_amount);
        $this->assertSame('0.00', $order->shipping_cost);
        $this->assertSame('950.00', $order->total_amount);
        $this->assertSame(1, Coupon::first()->used_count);
    }

    public function test_cannot_buy_more_than_stock_and_cancel_restores_it(): void
    {
        $product = $this->product(['stock' => 1], [1 => 500, 2 => 900]);
        $two = $product->packs()->where('units', 2)->first();
        $this->post('/cart/add', ['product_id' => $product->id, 'pack_id' => $two->id]);
        $this->post('/checkout', $this->address());
        $this->assertSame(0, Order::count());

        $single = $this->product(['stock' => 1]);
        $this->flushSession();
        $this->post('/cart/add', ['product_id' => $single->id]);
        $this->post('/checkout', $this->address());
        $this->assertSame(0, $single->fresh()->stock);
        Order::firstOrFail()->update(['order_status' => 'cancelled']);
        $this->assertSame(1, $single->fresh()->stock);
    }

    public function test_online_payment_is_only_accepted_with_a_valid_signature(): void
    {
        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'test-secret', 'services.razorpay.webhook_secret' => 'hook-secret']);
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_ABC'])]);
        Setting::set('prepaid_discount_percent', '10');

        $product = $this->product(['sale_price' => 1000, 'price' => 1200]);
        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->post('/checkout', $this->address(['payment_method' => 'razorpay']))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('900.00', $order->total_amount);
        $this->assertSame('awaiting_payment', $order->order_status);
        $this->assertSame(10, $product->fresh()->stock, 'unpaid orders take no stock');
        Http::assertSent(fn ($r) => $r['amount'] === 90000);
        $this->get('/payment/'.$order->order_number)->assertOk()->assertSee('order_ABC');

        $reply = ['razorpay_order_id' => 'order_ABC', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => 'forged'];
        $this->post('/payment/'.$order->order_number, $reply);
        $this->assertSame('pending', $order->fresh()->payment_status);

        $reply['razorpay_signature'] = hash_hmac('sha256', 'order_ABC|pay_1', 'test-secret');
        $this->post('/payment/'.$order->order_number, $reply);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(9, $product->fresh()->stock);

        // The webhook for the same payment must not take stock again.
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_1', 'order_id' => 'order_ABC', 'amount' => 90000]]]]);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'hook-secret')];
        $this->call('POST', '/webhooks/razorpay', [], [], [], $headers, $body)->assertNoContent();
        $this->assertSame(9, $product->fresh()->stock);
        $this->call('POST', '/webhooks/razorpay', [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => 'bad'], $body)->assertStatus(400);
    }

    public function test_orders_are_private(): void
    {
        $order = $this->order($this->product(), ['user_id' => $this->customer()->id]);

        $this->get('/order/'.$order->order_number)->assertNotFound();
        $this->actingAs($this->customer())->get('/order/'.$order->order_number)->assertNotFound();
        $this->actingAs($order->user)->get('/order/'.$order->order_number)->assertOk();
        $this->actingAs($order->user)->get('/account')->assertOk()->assertSee($order->order_number);

        $this->post('/track-order', ['order_number' => $order->order_number, 'phone' => '9111111111'])->assertSee('No order matches');
        $this->post('/track-order', ['order_number' => $order->order_number, 'phone' => '9000000000'])->assertSee($order->order_number);
    }

    public function test_registration_cannot_make_an_admin(): void
    {
        $this->post('/register', [
            'name' => 'Eve', 'email' => 'eve@example.test', 'phone' => '9876543210',
            'password' => 'long-password-1', 'password_confirmation' => 'long-password-1', 'role' => 'admin',
        ])->assertRedirect('/account');

        $this->assertSame('customer', \App\Models\User::where('email', 'eve@example.test')->value('role'));
    }

    public function test_review_waits_for_approval_and_enquiry_is_saved(): void
    {
        $product = $this->product();
        $this->actingAs($this->customer())->post('/product/'.$product->slug.'/review', ['rating' => 5, 'comment' => 'Good']);
        $this->assertSame(0, $product->reviews()->count());

        $this->post('/enquiry', ['type' => 'contact', 'name' => 'Asha', 'phone' => '9876543210', 'email' => 'asha@example.test', 'message' => 'Hello']);
        $this->assertDatabaseHas('contact_messages', ['name' => 'Asha']);
    }
}
