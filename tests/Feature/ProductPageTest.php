<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class ProductPageTest extends ShopTestCase
{
    public function test_page_offers_packs_quantity_and_both_buy_buttons(): void
    {
        $product = $this->product(['name' => 'Alpha Juice', 'description' => '<p>About alpha</p>'], [1 => 500, 2 => 900]);

        $this->get('/product/'.$product->slug)->assertOk()
            ->assertSee('Save ₹100 (17% off)')
            ->assertSee('data-off="Save ₹300 (25% off)"', false)
            ->assertSee('name="pack_id"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('name="buy_now"', false)
            ->assertSee('About alpha')
            ->assertSee('No reviews yet.');
    }

    public function test_every_image_is_in_the_slider_and_the_full_screen_view(): void
    {
        $product = $this->product(['image' => 'one.png']);
        $product->images()->create(['path' => 'two.png']);

        $this->get('/product/'.$product->slug)->assertOk()
            ->assertSee('data-gallery', false)
            ->assertSee('class="lightbox"', false)
            ->assertSee('data-open="1"', false)
            ->assertSee('data-go="1"', false);
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = $this->product(['stock' => 0]);

        $this->get('/product/'.$product->slug)->assertOk()
            ->assertSee('Out of stock')
            ->assertDontSee('name="quantity"', false)
            ->assertDontSee('sticky-buy', false);
    }
}
