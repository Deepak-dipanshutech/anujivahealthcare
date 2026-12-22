<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\ShopTestCase;

/** The owner can add a combo and change any price from the admin, and the shop and the cart follow at once. */
class ComboAndPriceAdminTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        $this->actingAs($this->admin());
    }

    private function packs(array $prices, int $base): array
    {
        return collect($prices)->map(fn ($price, $i) => [
            'label' => ($i + 1).' Month'.($i ? 's' : ''), 'units' => $i + 1, 'badge' => '',
            'regular_price' => ($i + 1) * $base, 'price' => $price, 'is_active' => true,
        ])->all();
    }

    public function test_a_combo_can_be_added_with_its_four_pack_prices(): void
    {
        $undo = Repeater::fake();

        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Admin Combo', 'slug' => 'admin-combo', 'price' => 1400, 'sale_price' => 1299, 'stock' => 20,
            'is_combo' => true, 'is_featured' => true,
            'packs' => $this->packs([1299, 2499, 3599, 4499], 1400),
        ])->call('create')->assertHasNoFormErrors();

        $combo = Product::where('slug', 'admin-combo')->firstOrFail();
        $this->assertTrue($combo->is_combo);
        $this->assertSame([1299.0, 2499.0, 3599.0, 4499.0], $combo->packs()->orderBy('units')->pluck('price')->map(fn ($p) => (float) $p)->all());
        $this->get('/product/admin-combo')->assertOk()->assertSee('4,499')->assertSee('5,600')->assertSee('Save ₹1,101');
        $this->get('/shop')->assertSee('Admin Combo');

        $undo();
    }

    public function test_changing_a_pack_price_in_the_admin_changes_the_shop_and_what_the_cart_charges(): void
    {
        $undo = Repeater::fake();
        $product = $this->product(['price' => 2000, 'sale_price' => 1500]);
        $product->packs()->create(['units' => 1, 'label' => '1 Month', 'regular_price' => 1500, 'price' => 1500]);
        $product->packs()->create(['units' => 2, 'label' => '2 Months', 'regular_price' => 3000, 'price' => 2800]);
        $two = $product->packs()->where('units', 2)->firstOrFail();

        $this->get('/product/'.$product->slug)->assertSee('2,800');

        $edit = Livewire::test(EditProduct::class, ['record' => $product->id]);
        $state = $edit->get('data.packs');
        foreach ($state as $key => $pack) {
            if ((int) $pack['units'] === 2) {
                $state[$key]['price'] = 2599;
            }
            if ((int) $pack['units'] === 1) {
                $state[$key]['price'] = 1450;
            }
        }
        $edit->fillForm(['sale_price' => 1450, 'packs' => $state])->call('save')->assertHasNoFormErrors();

        $this->get('/product/'.$product->slug)->assertSee('2,599')->assertSee('1,450')->assertDontSee('2,800');

        $this->post('/cart/add', ['product_id' => $product->id, 'pack_id' => $two->id]);
        $this->assertEquals(2599, app(Cart::class)->totals()['subtotal']);

        $undo();
    }

    public function test_the_mrp_and_selling_price_of_a_single_product_can_be_changed_and_the_badge_follows(): void
    {
        $product = $this->product(['price' => 1000, 'sale_price' => 900]);
        $this->get('/product/'.$product->slug)->assertSee('10% off');

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['price' => 1000, 'sale_price' => 650])->call('save')->assertHasNoFormErrors();

        $this->get('/product/'.$product->slug)->assertSee('35% off');
        $this->get('/shop')->assertSee('Save ₹350')->assertDontSee('35% OFF');
    }

    public function test_an_offer_price_above_the_regular_price_is_refused(): void
    {
        $undo = Repeater::fake();

        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Bad Combo', 'slug' => 'bad-combo', 'price' => 1000, 'sale_price' => 900, 'stock' => 1,
            'packs' => [['label' => '1 Month', 'units' => 1, 'badge' => '', 'regular_price' => 1000, 'price' => 1200, 'is_active' => true]],
        ])->call('create')->assertHasFormErrors();

        $this->assertDatabaseMissing('products', ['slug' => 'bad-combo']);
        $undo();
    }

    public function test_a_combo_can_be_hidden_and_removed_from_the_shop(): void
    {
        $combo = $this->product(['name' => 'Hide Me Combo', 'slug' => 'hide-me-combo', 'is_combo' => true], [1 => 500]);
        $this->get('/shop')->assertSee('Hide Me Combo');

        Livewire::test(EditProduct::class, ['record' => $combo->id])->fillForm(['is_active' => false])->call('save')->assertHasNoFormErrors();
        $this->get('/shop')->assertDontSee('Hide Me Combo');
        $this->get('/product/hide-me-combo')->assertNotFound();
    }

    public function test_combos_have_their_own_page_and_menu_entry_only_when_a_combo_exists(): void
    {
        $this->product(['name' => 'Plain Juice', 'slug' => 'plain-juice']);
        $this->get('/')->assertDontSee('/combos', false);

        $combo = $this->product(['name' => 'Pair Combo', 'slug' => 'pair-combo', 'is_combo' => true], [1 => 500]);
        $this->get('/')->assertSee(route('combos'), false)->assertSee('Combo Packs');
        $this->get('/combos')->assertOk()->assertSee('Combo packs')->assertSee('Pair Combo')->assertSee('product/pair-combo', false)->assertDontSee('product/plain-juice', false);
        $this->get('/shop')->assertSee('Plain Juice')->assertSee('Pair Combo');

        $combo->update(['is_active' => false]);
        $this->get('/combos')->assertOk()->assertDontSee('product/pair-combo', false);
        $this->get('/')->assertDontSee(route('combos'), false);
    }

    public function test_the_admin_picks_the_products_of_a_combo_and_the_combo_page_lists_them_with_links(): void
    {
        $juice = $this->product(['name' => 'Part Juice', 'slug' => 'part-juice', 'volume' => '500mL']);
        $caps = $this->product(['name' => 'Part Caps', 'slug' => 'part-caps']);
        $combo = $this->product(['name' => 'Set Combo', 'slug' => 'set-combo', 'is_combo' => true], [1 => 500]);
        $this->get('/product/set-combo')->assertOk()->assertDontSee('What is in this combo');

        Livewire::test(EditProduct::class, ['record' => $combo->id])
            ->fillForm(['comboItems' => [$juice->id, $caps->id]])->call('save')->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing([$juice->id, $caps->id], $combo->comboItems()->pluck('products.id')->all());
        $this->get('/product/set-combo')->assertOk()->assertSee('What is in this combo')
            ->assertSee('Part Juice')->assertSee('Part Caps')->assertSee(route('product', 'part-juice'), false);

        $juice->update(['is_active' => false]);
        $this->get('/product/set-combo')->assertDontSee(route('product', 'part-juice'), false);
    }

    public function test_a_combo_cannot_contain_another_combo(): void
    {
        $other = $this->product(['name' => 'Other Combo', 'slug' => 'other-combo', 'is_combo' => true]);
        $combo = $this->product(['name' => 'Outer Combo', 'slug' => 'outer-combo', 'is_combo' => true]);

        Livewire::test(EditProduct::class, ['record' => $combo->id])
            ->fillForm(['comboItems' => [$other->id]])->call('save')->assertHasFormErrors();
    }

    public function test_the_best_seller_position_is_saved_from_the_product_form(): void
    {
        $product = $this->product(['name' => 'Ranked', 'slug' => 'ranked']);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['is_featured' => true, 'bestseller_order' => 3])->call('save')->assertHasNoFormErrors();

        $this->assertSame(3, $product->fresh()->bestseller_order);
        $this->assertTrue($product->fresh()->is_featured);
    }
}
