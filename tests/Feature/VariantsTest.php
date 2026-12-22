<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\ShopTestCase;

class VariantsTest extends ShopTestCase
{
    /** @return array{0: Product, 1: Product, 2: Product} three sizes of one product, smallest first */
    private function sizes(string $group = 'buckthorn'): array
    {
        return [
            $this->product(['name' => 'Buckthorn 300', 'volume' => '300mL', 'variant_group' => $group, 'variant_sort' => 1, 'price' => 599, 'sale_price' => 510]),
            $this->product(['name' => 'Buckthorn 500', 'volume' => '500mL', 'variant_group' => $group, 'variant_sort' => 2, 'price' => 659, 'sale_price' => 560]),
            $this->product(['name' => 'Buckthorn 1000', 'volume' => '1000mL', 'variant_group' => $group, 'variant_sort' => 3, 'price' => 2449, 'sale_price' => 1714]),
        ];
    }

    public function test_variants_are_the_active_sizes_of_the_group_smallest_first(): void
    {
        [$small, $mid, $big] = $this->sizes();
        $mid->update(['is_active' => false]);
        $this->product(['name' => 'Other', 'variant_group' => 'other', 'variant_sort' => 1]);

        $this->assertSame([$small->id, $big->id], $big->fresh()->variants->pluck('id')->all());
        $this->assertTrue($big->fresh()->hasVariants());
    }

    public function test_a_product_alone_in_its_group_is_not_a_variant_product(): void
    {
        $alone = $this->product(['variant_group' => 'solo']);
        $plain = $this->product();

        $this->assertFalse($alone->fresh()->hasVariants());
        $this->assertFalse($plain->fresh()->hasVariants());
        $this->assertCount(0, $plain->fresh()->variants);
    }

    public function test_collapse_keeps_one_row_per_group_and_every_ungrouped_product(): void
    {
        [$small, $mid, $big] = $this->sizes();
        $plain = $this->product();

        $kept = Product::collapseVariants(Product::orderBy('id')->get());

        $this->assertSame([$small->id, $plain->id], $kept->pluck('id')->all());
    }

    public function test_collapse_prefers_a_size_that_is_in_stock(): void
    {
        [$small, $mid, $big] = $this->sizes();
        $small->update(['stock' => 0]);

        $this->assertSame([$mid->id], Product::collapseVariants(Product::orderBy('id')->get())->pluck('id')->all());

        $mid->update(['stock' => 0]);
        $big->update(['stock' => 0]);
        $this->assertSame([$small->id], Product::collapseVariants(Product::orderBy('id')->get())->pluck('id')->all());
    }

    public function test_shop_shows_every_size_as_its_own_card_with_its_own_price_and_size(): void
    {
        $this->sizes();
        $this->product(['name' => 'Plain Oil']);

        $this->assertSame(['Buckthorn 300', 'Buckthorn 500', 'Buckthorn 1000', 'Plain Oil'], $this->cards('/shop'));
        $this->get('/shop')->assertSee('300mL')->assertSee('1000mL')->assertSee('₹510')->assertSee('₹1,714')->assertDontSee('300mL · 500mL', false);
    }

    public function test_search_that_only_matches_a_larger_size_still_shows_the_product(): void
    {
        $this->sizes();

        $this->assertSame(['Buckthorn 1000'], $this->cards('/shop?q=Buckthorn+1000'));
    }

    public function test_a_sold_out_size_is_listed_as_out_of_stock_and_the_others_as_in_stock(): void
    {
        [$small] = $this->sizes();
        $small->update(['stock' => 0]);

        $this->assertSame(['Buckthorn 300', 'Buckthorn 500', 'Buckthorn 1000'], $this->cards('/shop'));
        $this->assertSame(['Buckthorn 500', 'Buckthorn 1000'], $this->cards('/shop?stock[]=in'));
        $this->assertSame(['Buckthorn 300'], $this->cards('/shop?stock[]=out'));
    }

    public function test_stock_counts_in_the_sidebar_count_every_size(): void
    {
        $this->sizes();
        $this->product(['stock' => 0]);

        $this->get('/shop')->assertOk()->assertSee('In stock (3)', false)->assertSee('Out of stock (1)', false);
    }

    public function test_home_lists_every_size_of_a_featured_group(): void
    {
        foreach ($this->sizes() as $size) {
            $size->update(['is_featured' => true]);
        }

        $titles = $this->cards('/');

        $this->assertContains('Buckthorn 300', $titles);
        $this->assertContains('Buckthorn 500', $titles);
        $this->assertContains('Buckthorn 1000', $titles);
    }

    public function test_related_products_skip_the_other_sizes_of_the_same_product(): void
    {
        [$small] = $this->sizes();
        $this->product(['name' => 'Cousin Oil']);

        $this->assertSame(['Cousin Oil'], $this->cards('/product/'.$small->slug));
    }

    public function test_product_page_offers_every_active_size_as_a_link_and_marks_the_current_one(): void
    {
        [$small, $mid, $big] = $this->sizes();
        $mid->update(['is_active' => false]);

        $html = $this->get('/product/'.$big->slug)->assertOk()
            ->assertSee('id="pdp-root"', false)
            ->assertSee('href="'.$small->url().'" data-variant', false)
            ->assertSee('href="'.$big->url().'" data-variant', false)
            ->assertDontSee($mid->url())
            ->getContent();

        $this->assertSame(1, substr_count($html, 'aria-current="true"'));
        $this->assertMatchesRegularExpression('#aria-current="true"[^>]*>1000mL#', $html);
    }

    public function test_every_size_keeps_its_own_page_price_and_stock(): void
    {
        [$small, , $big] = $this->sizes();
        $big->update(['stock' => 0]);

        $this->get('/product/'.$small->slug)->assertOk()->assertSee('₹510')->assertSee('name="buy_now"', false);
        $this->get('/product/'.$big->slug)->assertOk()->assertSee('₹1,714')->assertSee('Out of stock')->assertDontSee('name="buy_now"', false);
    }

    public function test_product_page_has_no_size_chips_for_a_plain_product_or_a_group_of_one(): void
    {
        $plain = $this->product();
        $solo = $this->product(['variant_group' => 'solo']);

        $this->get('/product/'.$plain->slug)->assertOk()->assertDontSee('data-variant', false);
        $this->get('/product/'.$solo->slug)->assertOk()->assertDontSee('data-variant', false);
    }

    public function test_reviews_of_all_sizes_show_on_each_size_page_and_the_form_posts_to_the_page_shown(): void
    {
        [$small, , $big] = $this->sizes();
        $small->reviews()->getRelated()->create(['product_id' => $small->id, 'user_id' => $this->customer()->id, 'name' => 'Asha', 'rating' => 5, 'comment' => 'Works for me', 'status' => 'approved']);

        $this->get('/product/'.$big->slug)->assertOk()->assertSee('Works for me')->assertSee('Asha');

        $this->actingAs($this->customer())->get('/product/'.$big->slug)->assertSee('action="'.route('review', $big->slug).'"', false);
    }

    /** Titles of the product cards on a page (the header search box also lists every name). */
    private function cards(string $path): array
    {
        preg_match_all('#<article class="card">.*?<h3><a [^>]*>(.*?)</a></h3>#s', $this->get($path)->assertOk()->getContent(), $found);

        return array_map(fn ($title) => trim(html_entity_decode($title)), $found[1]);
    }

public function test_variant_reviews_come_from_every_active_size_but_only_when_approved(): void
    {
        [$small, $mid, $big] = $this->sizes();
        $user = $this->customer();
        $small->reviews()->getRelated()->create(['product_id' => $small->id, 'user_id' => $user->id, 'name' => 'A', 'rating' => 5, 'comment' => 'Great', 'status' => 'approved']);
        $big->reviews()->getRelated()->create(['product_id' => $big->id, 'user_id' => $this->customer()->id, 'name' => 'B', 'rating' => 4, 'comment' => 'Good', 'status' => 'approved']);
        $mid->reviews()->getRelated()->create(['product_id' => $mid->id, 'user_id' => $this->customer()->id, 'name' => 'C', 'rating' => 1, 'comment' => 'Not yet', 'status' => 'pending']);

        $this->assertCount(2, $mid->fresh()->variantReviews());
        $this->assertCount(0, $this->product()->variantReviews());
    }
}
