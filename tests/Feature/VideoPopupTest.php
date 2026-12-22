<?php

namespace Tests\Feature;

use App\Models\HomeSection;
use App\Models\Video;
use Tests\ShopTestCase;

class VideoPopupTest extends ShopTestCase
{
    public function test_each_video_carries_its_product_for_the_popup(): void
    {
        HomeSection::updateOrCreate(['key' => 'videos'], ['title' => 'Watch & Shop', 'is_active' => true, 'sort_order' => 1]);
        $product = $this->product();
        Video::create(['title' => 'Routine', 'url' => 'https://youtube.com/shorts/abcdefghijk', 'product_id' => $product->id, 'is_active' => true]);

        $this->get('/')->assertOk()
            ->assertSee('class="video-product"', false)
            ->assertSee('class="vp-info"', false)
            ->assertSee('name="product_id" value="'.$product->id.'"', false);
    }

    public function test_video_cards_show_a_price_range_only_when_packs_differ(): void
    {
        $this->assertSame('₹500', $this->product()->priceRange());
        $this->assertSame('₹550 – ₹1,500', $this->product([], [1 => 550, 3 => 1500])->priceRange());
    }
}
