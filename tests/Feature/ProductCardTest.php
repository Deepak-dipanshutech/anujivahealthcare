<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class ProductCardTest extends ShopTestCase
{
    public function test_a_card_carries_a_second_photo_only_when_the_product_has_one(): void
    {
        $this->product(['image' => 'products/one.jpg']);
        $this->get('/shop')->assertOk()->assertDontSee('card-alt', false);

        $product = $this->product(['image' => 'products/front.jpg']);
        // The gallery often repeats the main photo; the card must skip it.
        $product->images()->create(['path' => 'products/front.jpg']);
        $product->images()->create(['path' => 'products/back.jpg', 'sort_order' => 1]);

        $html = $this->get('/shop')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'card-alt'));
        $this->assertStringContainsString('uploads/products/back.jpg', $html);
    }
}
