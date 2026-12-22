<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\ShopTestCase;

class HomePriorityTest extends ShopTestCase
{
    private function make(int $id, array $extra = []): Product
    {
        return Product::unguarded(fn () => Product::create($extra + [
            'id' => $id, 'name' => "P$id", 'slug' => "p-$id", 'price' => 600, 'sale_price' => 500, 'stock' => 10,
        ]));
    }

    /** A best seller with a position in the Best Sellers list (1 = first). */
    private function best(int $id, ?int $position, array $extra = []): Product
    {
        return $this->make($id, ['is_featured' => true, 'bestseller_order' => $position] + $extra);
    }

    /** Card titles of the Best Sellers section. */
    private function bestsellers(): array
    {
        $html = $this->get('/')->assertOk()->getContent();
        $section = substr($html, strpos($html, 'Best Sellers'));
        $section = substr($section, 0, strpos($section, '</section>'));
        preg_match_all('~<h3><a href="[^"]*">([^<]*)</a></h3>~', $section, $m);

        return $m[1];
    }

    public function test_best_sellers_follow_their_position_then_the_ones_without(): void
    {
        Product::query()->delete();
        $this->best(40, null);
        $this->best(41, null);
        $this->best(19, 3);
        $this->best(8, 2);
        $this->best(16, 1);
        $this->best(42, null);

        $this->assertSame(['P16', 'P8', 'P19', 'P40', 'P41', 'P42'], $this->bestsellers());
    }

    public function test_changing_a_position_in_admin_changes_the_order(): void
    {
        Product::query()->delete();
        $this->best(40, 2);
        $this->best(41, 1);
        $this->assertSame(['P41', 'P40'], $this->bestsellers());

        Product::whereKey(40)->update(['bestseller_order' => 1]);
        Product::whereKey(41)->update(['bestseller_order' => 5]);
        $this->assertSame(['P40', 'P41'], $this->bestsellers());
    }

    public function test_only_the_products_switched_on_as_best_seller_are_in_the_section(): void
    {
        Product::query()->delete();
        $this->best(40, null);
        $this->make(41);
        $this->make(16, ['bestseller_order' => 1]);   // has a position, but is not switched on

        $this->assertSame(['P40'], $this->bestsellers());

        Product::whereKey(41)->update(['is_featured' => true]);
        $this->assertSame(['P40', 'P41'], $this->bestsellers());
    }

    public function test_every_size_has_its_own_card_and_its_own_position(): void
    {
        Product::query()->delete();
        $this->best(50, null);
        $this->best(1, null, ['name' => 'Small', 'volume' => '300mL', 'variant_group' => 'sb', 'variant_sort' => 1]);
        $this->best(12, 2, ['name' => 'Big', 'volume' => '1000mL', 'variant_group' => 'sb', 'variant_sort' => 3]);
        $this->best(16, 1);

        $this->assertSame(['P16', 'Big', 'Small', 'P50'], $this->bestsellers());
    }

    public function test_a_sold_out_size_keeps_its_own_card(): void
    {
        Product::query()->delete();
        $this->best(1, null, ['name' => 'Small', 'variant_group' => 'sb', 'variant_sort' => 1]);
        $this->best(12, 1, ['name' => 'Big', 'variant_group' => 'sb', 'variant_sort' => 3, 'stock' => 0]);

        $this->assertSame(['Big', 'Small'], $this->bestsellers());
    }

    /** Card titles on /shop, in order. */
    private function shopCards(string $query = ''): array
    {
        $html = $this->get('/shop'.$query)->assertOk()->getContent();
        $html = substr($html, strpos($html, '<main'));
        preg_match_all('~<h3><a href="[^"]*">([^<]*)</a></h3>~', $html, $m);

        return $m[1];
    }

    public function test_shop_puts_the_positioned_best_sellers_first_then_the_rest(): void
    {
        Product::query()->delete();
        $this->make(40);
        $this->best(19, 3);
        $this->best(41, null);
        $this->best(8, 2);
        $this->best(16, 1);

        $this->assertSame(['P16', 'P8', 'P19', 'P41', 'P40'], $this->shopCards());
    }

    public function test_shop_places_each_size_by_its_own_position(): void
    {
        Product::query()->delete();
        $this->make(50);
        $this->best(1, null, ['name' => 'Small', 'volume' => '300mL', 'variant_group' => 'sb', 'variant_sort' => 1]);
        $this->best(12, 2, ['name' => 'Big', 'volume' => '1000mL', 'variant_group' => 'sb', 'variant_sort' => 3]);
        $this->best(16, 1);

        $this->assertSame(['P16', 'Big', 'Small', 'P50'], $this->shopCards());
    }

    public function test_shop_keeps_the_order_the_visitor_asked_for(): void
    {
        Product::query()->delete();
        $this->best(16, 1, ['sale_price' => 900]);
        $this->make(60, ['sale_price' => 100]);

        $this->assertSame(['P60', 'P16'], $this->shopCards('?sort=price_low'));
        $this->assertSame(['P16', 'P60'], $this->shopCards('?sort=price_high'));
    }

    public function test_the_section_shows_twelve_at_most(): void
    {
        Product::query()->delete();
        foreach (range(60, 75) as $id) { $this->best($id, null); }

        $this->assertCount(12, $this->bestsellers());
    }

    public function test_admin_can_set_the_position_from_the_product_list(): void
    {
        Product::query()->delete();
        $product = $this->best(40, null);

        \Livewire\Livewire::actingAs($this->admin())->test(\App\Filament\Resources\ProductResource\Pages\ListProducts::class)
            ->assertTableColumnExists('bestseller_order');
    }

    /** Card titles of the All tab of Shop our collections. */
    private function allTab(): array
    {
        $html = $this->get('/')->assertOk()->getContent();
        $panel = substr($html, strpos($html, 'id="panel-all"'));
        $panel = substr($panel, 0, strpos($panel, 'View all products'));
        preg_match_all('~<h3><a href="[^"]*">([^<]*)</a></h3>~', $panel, $m);

        return $m[1];
    }

    public function test_the_all_tab_of_the_collections_follows_the_collection_position(): void
    {
        Product::query()->delete();
        $category = \App\Models\Category::create(['name' => 'Juices', 'slug' => 'juices', 'is_active' => true]);
        foreach ([[40, null], [41, 2], [16, null], [42, 1]] as [$id, $position]) {
            $this->make($id, ['category_id' => $category->id, 'collection_order' => $position]);
        }
        Product::whereKey(16)->update(['is_featured' => true, 'bestseller_order' => 1]);

        // Positions first (42, 41); the others follow in the best seller order (16 is a ranked best seller), then the rest.
        $this->assertSame(['P42', 'P41', 'P16', 'P40'], $this->allTab());
    }
}
