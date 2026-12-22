<?php

namespace Tests\Feature;

use App\Models\Coupon;
use Tests\ShopTestCase;

class CartPageTest extends ShopTestCase
{
    public function test_cart_page_shows_what_the_customer_saves(): void
    {
        $product = $this->product(); // MRP 600, sells at 500
        $this->post('/cart/add', ['product_id' => $product->id, 'quantity' => 2]);

        $this->get('/cart')->assertOk()
            ->assertSee('2 items')
            ->assertSee('₹1,200')                 // total MRP
            ->assertSee('You save ₹200')
            ->assertSee('Proceed to checkout');
    }

    public function test_applied_coupon_can_be_removed(): void
    {
        Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $this->post('/cart/add', ['product_id' => $this->product()->id]);
        $this->post('/cart/coupon', ['code' => 'save10']);

        $this->get('/cart')->assertOk()->assertSee('<b>SAVE10</b> applied', false);
        $this->post('/cart/coupon', ['code' => '']);
        $this->get('/cart')->assertOk()->assertSee('placeholder="Coupon code"', false)->assertDontSee('applied</span>', false);
    }

    public function test_empty_cart_suggests_bestsellers(): void
    {
        $product = $this->product(['is_featured' => true]);

        $response = $this->get('/cart')->assertOk()->assertSee('Your cart is empty');
        $this->assertSame([$product->id], $response->viewData('bestsellers')->pluck('id')->all());
    }
}
