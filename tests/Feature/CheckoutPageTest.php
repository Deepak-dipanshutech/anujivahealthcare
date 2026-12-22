<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class CheckoutPageTest extends ShopTestCase
{
    public function test_checkout_page_keeps_the_order_fields_and_shows_the_summary(): void
    {
        $product = $this->product(); // MRP 600, sells at 500
        $this->post('/cart/add', ['product_id' => $product->id]);

        $response = $this->get('/checkout')->assertOk()
            ->assertSee('You save ₹100 on this order')
            ->assertSee('name="payment_method" value="cod"', false);
        foreach (['name', 'phone', 'email', 'address', 'city', 'state', 'pincode'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }
    }
}
