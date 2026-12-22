<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\ShopTestCase;

class HeroProductsTest extends ShopTestCase
{
    private function combo(int $id, string $name, array $extra = []): void
    {
        Product::unguarded(fn () => Product::create($extra + [
            'id' => $id, 'name' => $name, 'slug' => "combo-$id", 'price' => 600, 'sale_price' => 500,
            'stock' => 10, 'is_combo' => true,
        ]));
    }

    private function slides(string $html): array
    {
        preg_match('~<aside class="hero-side".*?</aside>~s', $html, $side);
        preg_match_all('~<h3><a href="[^"]*">([^<]*)</a></h3>~', $side[0] ?? '', $names);

        return $names[1];
    }

    private function banner(): void
    {
        \App\Models\Banner::create(['title' => 'Offer', 'image' => 'banners/x.webp', 'sort_order' => 1, 'is_active' => true]);
    }

    public function test_banner_side_shows_only_the_combos(): void
    {
        $this->banner();
        Product::query()->delete();
        $this->combo(90, 'Combo A');
        $this->combo(91, 'Combo B');
        Product::unguarded(fn () => Product::create(['id' => 16, 'name' => 'Plain Juice', 'slug' => 'plain', 'price' => 600, 'sale_price' => 500, 'stock' => 10]));

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(['Combo A', 'Combo B'], $this->slides($html));
        $this->assertStringContainsString('hero-split has-side', $html);
    }

    public function test_a_switched_off_combo_is_skipped(): void
    {
        $this->banner();
        Product::query()->delete();
        $this->combo(90, 'Combo A');
        $this->combo(91, 'Combo B', ['is_active' => false]);

        $this->assertSame(['Combo A'], $this->slides($this->get('/')->getContent()));
    }

    public function test_the_banner_stays_full_width_when_there_is_no_combo(): void
    {
        $this->banner();
        Product::query()->delete();
        Product::unguarded(fn () => Product::create(['id' => 16, 'name' => 'Plain Juice', 'slug' => 'plain', 'price' => 600, 'sale_price' => 500, 'stock' => 10]));

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('hero-side', $html);
        $this->assertStringNotContainsString('has-side', $html);
    }

    public function test_admin_settings_have_no_field_for_them(): void
    {
        $this->actingAs($this->admin())->get('/admin/manage-settings')->assertOk()->assertDontSee('Products beside the banner');
    }
}