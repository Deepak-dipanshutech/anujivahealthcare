<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Tests\ShopTestCase;

/** Meta Pixel events: what was added to the cart and what was bought. Products and amounts only. */
class PixelEventsTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('meta_pixel_id', '1722843485897619');
    }

    private function address(string $method = 'cod'): array
    {
        return ['name' => 'Asha Verma', 'phone' => '9876543210', 'email' => 'asha@example.test', 'address' => '12 Test Road',
            'city' => 'Noida', 'state' => 'Uttar Pradesh', 'pincode' => '201301', 'payment_method' => $method];
    }

    /** The data handed to fbq('track', $name, ...) on a page, or null when the page does not send it. */
    private function tracked(string $html, string $name): ?array
    {
        return preg_match('~fbq\(\'track\', "'.$name.'", (\{.*?\}), (\{.*?\})\);~', $html, $m)
            ? ['data' => json_decode($m[1], true), 'options' => json_decode($m[2], true)]
            : null;
    }

    private function drawerEvent(string $html): ?array
    {
        return preg_match('~data-pixel="([^"]*)"~', $html, $m) ? json_decode(html_entity_decode($m[1], ENT_QUOTES), true) : null;
    }

    public function test_adding_from_the_drawer_hands_the_event_to_the_page(): void
    {
        $product = $this->product([], [1 => 500, 2 => 900]);
        $pack = $product->packs()->where('units', 2)->first();

        $html = $this->post('/cart/add', ['product_id' => $product->id, 'pack_id' => $pack->id, 'quantity' => 2, 'drawer' => 1])->assertOk()->getContent();

        $event = $this->drawerEvent($html);
        $this->assertSame('AddToCart', $event['name']);
        $this->assertSame([(string) $product->id], $event['data']['content_ids']);
        $this->assertEquals(1800, $event['data']['value']);
        $this->assertSame('INR', $event['data']['currency']);
        $this->assertNull($this->drawerEvent($this->get('/cart/drawer')->getContent()), 'opening the cart adds nothing');
        $this->assertNull($this->tracked($this->get('/shop')->getContent(), 'AddToCart'), 'not sent a second time');
    }

    public function test_adding_without_the_drawer_sends_the_event_on_the_next_page_once(): void
    {
        $product = $this->product(['price' => 600, 'sale_price' => 450]);

        $this->post('/cart/add', ['product_id' => $product->id])->assertRedirect(route('cart'));

        $this->assertEquals(450, $this->tracked($this->get('/cart')->getContent(), 'AddToCart')['data']['value']);
        $this->assertNull($this->tracked($this->get('/cart')->getContent(), 'AddToCart'));
    }

    public function test_nothing_is_sent_when_there_is_not_enough_stock(): void
    {
        $product = $this->product(['stock' => 0]);

        $html = $this->post('/cart/add', ['product_id' => $product->id, 'drawer' => 1])->getContent();

        $this->assertNull($this->drawerEvent($html));
    }

    public function test_a_cod_order_is_a_purchase_once_with_the_total_and_no_personal_details(): void
    {
        $product = $this->product(['price' => 600, 'sale_price' => 500]);
        $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2]);
        $this->get('/cart');

        $this->post('/checkout', $this->address())->assertRedirect();
        $order = Order::firstOrFail();
        $html = $this->get('/order/'.$order->order_number)->getContent();

        $purchase = $this->tracked($html, 'Purchase');
        $this->assertEquals((float) $order->total_amount, $purchase['data']['value']);
        $this->assertSame('INR', $purchase['data']['currency']);
        $this->assertSame([['id' => (string) $product->id, 'quantity' => 2]], $purchase['data']['contents']);
        $this->assertSame($order->order_number, $purchase['options']['eventID']);
        foreach (['Asha', '9876543210', 'asha@', 'Test Road'] as $private) {
            $this->assertStringNotContainsString($private, json_encode($purchase));
        }
        $this->assertNull($this->tracked($this->get('/order/'.$order->order_number)->getContent(), 'Purchase'), 'a refresh does not count again');
    }

    public function test_an_online_order_is_a_purchase_only_after_the_payment_is_verified(): void
    {
        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'test-secret']);
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_ABC'])]);
        $product = $this->product();
        $this->post('/cart/add', ['product_id' => $product->id]);
        $this->get('/cart');
        $this->post('/checkout', $this->address('razorpay'));
        $order = Order::firstOrFail();

        $this->assertNull($this->tracked($this->get('/payment/'.$order->order_number)->getContent(), 'Purchase'));
        $reply = ['razorpay_order_id' => 'order_ABC', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => 'forged'];
        $this->post('/payment/'.$order->order_number, $reply);
        $this->assertNull($this->tracked($this->get('/payment/'.$order->order_number)->getContent(), 'Purchase'));

        $reply['razorpay_signature'] = hash_hmac('sha256', 'order_ABC|pay_1', 'test-secret');
        $this->post('/payment/'.$order->order_number, $reply)->assertRedirect(route('order.show', $order->order_number));

        $this->assertEquals((float) $order->total_amount, $this->tracked($this->get('/order/'.$order->order_number)->getContent(), 'Purchase')['data']['value']);
    }
}
