<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class CatalogFilterTest extends ShopTestCase
{
    private function names(string $query): array
    {
        return $this->get('/shop'.$query)->assertOk()->viewData('products')->pluck('name')->sort()->values()->all();
    }

    public function test_price_and_availability_filters_use_what_the_card_shows(): void
    {
        $this->product(['name' => 'Alpha'], [1 => 550, 3 => 1500]); // card shows the first pack, 550
        $this->product(['name' => 'Beta']);                          // card shows the sale price, 500
        $this->product(['name' => 'Gamma', 'stock' => 0]);

        $this->assertSame(['Alpha'], $this->names('?min=540'));
        $this->assertSame(['Beta', 'Gamma'], $this->names('?max=520'));
        $this->assertSame(['Gamma'], $this->names('?stock[]=out'));
        $this->assertSame(['Alpha', 'Beta'], $this->names('?stock[]=in'));
        $this->assertSame(['Alpha', 'Beta', 'Gamma'], $this->names('?stock[]=in&stock[]=out'));
        $this->assertSame(['Alpha', 'Beta', 'Gamma'], $this->names('?min=abc&max=&stock=zzz'));
    }

    public function test_price_sort_follows_what_the_card_shows(): void
    {
        $this->product(['name' => 'Alpha', 'sale_price' => 100], [1 => 550]);   // old sale price; card shows 550
        $this->product(['name' => 'Beta']);                                      // card shows 500
        $this->product(['name' => 'Gamma', 'price' => 520, 'sale_price' => 0]);  // no sale; card shows 520

        $order = fn (string $sort) => $this->get("/shop?sort=$sort")->assertOk()->viewData('products')->pluck('name')->all();

        $this->assertSame(['Beta', 'Gamma', 'Alpha'], $order('price_low'));
        $this->assertSame(['Alpha', 'Gamma', 'Beta'], $order('price_high'));
    }
}
