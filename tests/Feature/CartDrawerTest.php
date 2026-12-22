<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class CartDrawerTest extends ShopTestCase
{
    public function test_the_drawer_shows_an_empty_cart_with_bestsellers(): void
    {
        $product = $this->product(['is_featured' => true]);

        $this->get('/cart/drawer')->assertOk()
            ->assertSee('Your cart is empty')
            ->assertSee($product->name)
            ->assertSee('data-count="0"', false)
            ->assertDontSee('<html', false);
    }

    public function test_adding_and_removing_from_the_drawer_returns_the_new_drawer(): void
    {
        $product = $this->product();

        $this->post('/cart/add', ['product_id' => $product->id, 'drawer' => 1])
            ->assertOk()->assertSee($product->name)->assertSee('data-count="1"', false);

        $this->post('/cart/update', ['key' => $product->id.':0', 'quantity' => 3, 'drawer' => 1])
            ->assertOk()->assertSee('data-count="3"', false);

        $this->post('/cart/update', ['key' => $product->id.':0', 'quantity' => 0, 'drawer' => 1])
            ->assertOk()->assertSee('Your cart is empty');
    }

    public function test_the_drawer_says_when_there_is_not_enough_stock(): void
    {
        $product = $this->product(['stock' => 0]);

        $this->post('/cart/add', ['product_id' => $product->id, 'drawer' => 1])
            ->assertOk()->assertSee('does not have enough stock')->assertSee('data-count="0"', false);
    }
}
