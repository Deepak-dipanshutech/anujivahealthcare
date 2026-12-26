<?php

namespace Database\Seeders;

use App\Models\HomeSection;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Client price lists (2026-12) and the default storefront content. Run after anujiva:import. */
class ShopSeeder extends Seeder
{
    /** product id (same as old site) => price of 1, 2, 3 and 4 month packs */
    private const PACKS = [
        21 => [849, 1548, 2197, 2596],
        17 => [551, 952, 1303, 1404],
        18 => [934, 1718, 2452, 2936],
        20 => [424, 798, 1147, 1496],
        6 => [1499, 2798, 4072, 4996],
        5 => [1299, 2398, 3472, 4196],
        11 => [1869, 3538, 5182, 6476],
        12 => [1869, 3538, 5182, 6476],
        9 => [1699, 3198, 4672, 5796],
        15 => [1699, 3198, 4672, 5796],
        16 => [1997, 3794, 5566, 6988],
        10 => [2124, 4048, 5947, 7496],
        14 => [161, 302, 438, 544],
        19 => [594, 1143, 1642, 1891],
        13 => [240, 478, 717, 946],   // Joint Care Roll-On, client price list
    ];

    /** Products with no client price list: the packs are the MRP times the months, less this much for 1, 2, 3 and 4 months. */
    private const SIZE_PACK_DISCOUNT = [15, 18, 21, 32];

    private const SIZE_PACK_PRODUCTS = [1, 2, 3, 4, 7, 8];

    private const BADGES = [1 => 'Starter Pack', 2 => 'Saver Pack', 3 => 'Value Pack', 4 => 'Best Value'];

    public function run(): void
    {
        foreach (self::PACKS as $id => $prices) {
            $product = Product::find($id);
            if (! $product) {
                continue;
            }
            // The struck-through price of a pack is the product's original price times the months (2x, 3x, 4x).
            $this->packs($product, $prices, array_map(fn ($n) => $n * (float) $product->price, [1, 2, 3, 4]));
            // The one-month price is also the product's selling price.
            $product->update(['sale_price' => $prices[0]]);
        }

        foreach (self::SIZE_PACK_PRODUCTS as $id) {
            $product = Product::find($id);
            if (! $product) {
                continue;
            }
            $mrp = (float) $product->price;
            $prices = array_map(fn ($n) => (int) round($n * $mrp * (100 - self::SIZE_PACK_DISCOUNT[$n - 1]) / 100), [1, 2, 3, 4]);
            $this->packs($product, $prices, array_map(fn ($n) => $n * $mrp, [1, 2, 3, 4]));
            $product->update(['sale_price' => $prices[0]]);
        }

        $this->combo(
            'anujiva-diabetes-care-combo', 'Anujiva Diabetes Care Combo', [17, 21],
            [1400, 2800, 4200, 5600],
            'Diabocare Juice 500 ml + Sugar Care Capsules (60)',
        );
        $this->combo(
            'anujiva-power-plus-combo', 'Anujiva Power Plus Men Wellness Combo', [18, 20],
            [1358, 2716, 4074, 5432],
            'Power Plus Capsules (60) + Power X Oil 30 ml',
        );

        // No client price for this one: the struck price of each pack is Ortho Care for N months + N Joint Care roll-ons.
        $this->combo(
            'anujiva-joint-care-combo', 'Anujiva Joint Care Combo', [15, 13],
            [1948, 3896, 5844, 7792],
            'Ortho Care Concentrated Premium Drink + Joint Care Roll-On',
        );

        // No client price either: the struck price of each pack is N of each drink at its own price.
        $this->combo(
            'anujiva-women-care-sea-buckthorn-combo', 'Anujiva Women Care & Sea Buckthorn Combo', [2, 1],
            [1198, 2396, 3594, 4792],
            'Women Care Concentrated Premium Drink 500 ml + Sea Buckthorn Concentrated Premium Drink 300 ml',
        );

        $this->bestSellers();
        $this->settings();
        $this->sections();
    }

    /** Fills the Best Sellers row from real order history when the old site marked nothing. */
    private function bestSellers(): void
    {
        if (Product::where('is_featured', true)->where('is_combo', false)->exists()) {
            return;
        }
        $top = \Illuminate\Support\Facades\DB::table('order_items')->whereNotNull('product_id')
            ->groupBy('product_id')->orderByRaw('SUM(quantity) DESC')->limit(6)->pluck('product_id');
        $ids = $top->merge([21, 17, 18, 6, 11, 10])->unique()->take(6);
        Product::whereIn('id', $ids)->update(['is_featured' => true]);
    }

    private function packs(Product $product, array $prices, array $regular): void
    {
        foreach ($prices as $i => $price) {
            $units = $i + 1;
            $product->packs()->updateOrCreate(['units' => $units], [
                'label' => $units === 1 ? '1 Month' : "$units Months",
                'regular_price' => $regular[$i], 'price' => $price,
                'badge' => self::BADGES[$units], 'sort_order' => $units,
            ]);
        }
    }

    /** What a combo takes off its struck price, by months: 1, 2, 3 and 4 months. */
    private const COMBO_DISCOUNT = [20, 24, 27, 30];

    private function combo(string $slug, string $name, array $partIds, array $regular, string $contents): void
    {
        $prices = array_map(fn ($was, $i) => (int) round($was * (100 - self::COMBO_DISCOUNT[$i]) / 100), $regular, array_keys($regular));
        $parts = Product::findMany($partIds)->keyBy('id');
        if ($parts->count() !== count($partIds)) {
            return;
        }
        $first = $parts[$partIds[0]];
        $combo = Product::updateOrCreate(['slug' => $slug], [
            'name' => $name, 'is_combo' => true, 'category_id' => $first->category_id,
            'short_description' => 'Includes: '.$contents,
            'description' => '<p>This combo includes:</p><ul><li>'.implode('</li><li>', array_map(fn ($id) => e($parts[$id]->name), $partIds)).'</li></ul>',
            'volume' => 'Combo', 'price' => $regular[0], 'sale_price' => $prices[0],
            'stock' => $parts->min('stock'), 'image' => $first->image, 'is_featured' => true,
        ]);
        $this->packs($combo, $prices, $regular);
        $combo->comboItems()->sync(collect($partIds)->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->all());
    }

    private function settings(): void
    {
        // Added only when missing, so admin edits survive a re-run.
        $defaults = [
            'site_name' => 'Anujiva Healthcare',
            'announcement' => '100% Authentic Ayurvedic Formulations  •  Free shipping on orders over ₹999',
            'shipping_fee' => '120',
            'free_shipping_threshold' => '999',
            'cod_enabled' => '1',
            'cod_fee' => '0',
            'prepaid_discount_percent' => '0',
            'whatsapp_number' => '919821547888',
            'footer_disclaimer' => 'The information on this website is not a substitute for advice from your doctor or a qualified healthcare professional. Our products are not intended to diagnose, treat, cure or prevent any disease. Results may vary from person to person.',
            'facebook_url' => 'https://www.facebook.com/profile.php?id=61566283690315',
            'instagram_url' => 'https://www.instagram.com/anujivahealthcare/?hl=en',
            'youtube_url' => '',
        ];
        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function sections(): void
    {
        $why = [
            ['icon' => 'leaf', 'title' => 'Ayurvedic & Natural'],
            ['icon' => 'flask', 'title' => 'Clinically Researched Ingredients'],
            ['icon' => 'shield', 'title' => 'GMP Certified Facility'],
            ['icon' => 'award', 'title' => 'ISO 9001:2015 Certified'],
            ['icon' => 'check', 'title' => 'Safe & Effective Products'],
            ['icon' => 'users', 'title' => 'Trusted by Thousands'],
        ];
        $sections = [
            ['hero', null, null, null, null],
            ['concerns', 'Find your concern', 'Shop by Health Concern', null, null],
            ['bestsellers', 'Customer favourites', 'Best Sellers', null, null],
            ['videos', 'Reels & routines', 'Watch & Shop', null, null],
            ['new_arrivals', 'Just added', 'New Arrivals', null, null],
            ['consultation', 'Expert guidance', 'Free 30-minute Ayurvedic consultation', 'Get personalised health, lifestyle and diet suggestions from our Ayurvedic doctors, from the comfort of your home.', null],
            ['categories', null, null, null, null],
            ['why', null, 'Why Choose Anujiva?', null, $why],
            ['testimonials', 'Real reviews', 'What our customers say', null, null],
        ];
        foreach ($sections as $i => [$key, $eyebrow, $heading, $sub, $items]) {
            HomeSection::firstOrCreate(['key' => $key], [
                'eyebrow' => $eyebrow, 'heading' => $heading, 'subheading' => $sub, 'items' => $items, 'sort_order' => ($i + 1) * 10,
            ]);
        }
    }
}
