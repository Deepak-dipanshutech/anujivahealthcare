<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

/** Product cards say what the customer saves in rupees, not in percent. */
class SaveBadgeTest extends ShopTestCase
{
    public function test_a_card_shows_the_saving_from_the_smallest_pack_to_the_biggest(): void
    {
        // ShopTestCase prices a pack against 600 a month: these save 100, 250, 500 and 2,408.
        $this->product([], [1 => 500, 2 => 950, 3 => 1300, 4 => -8]);

        $this->get('/shop')->assertSee('<span class="tag">Save ₹100 to ₹2,408</span>', false)
            ->assertDontSee('% OFF</span>', false)->assertDontSee('save up to');
    }

    public function test_a_product_without_packs_shows_one_amount(): void
    {
        $this->product(['price' => 1000, 'sale_price' => 650]);

        $this->get('/shop')->assertSee('<span class="tag">Save ₹350</span>', false);
    }

    public function test_a_product_with_nothing_off_has_no_badge(): void
    {
        $this->product(['price' => 600, 'sale_price' => 600]);

        $this->get('/shop')->assertDontSee('class="tag"', false);
    }
}
