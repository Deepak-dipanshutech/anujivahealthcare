<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

/** A hand-edited address must not crash a page. */
class OddAddressTest extends ShopTestCase
{
    public function test_list_values_in_the_address_are_ignored(): void
    {
        $this->product();

        foreach (['/shop?q[]=1', '/shop?sort[]=1', '/search/suggest?q[]=1', '/reset-password/abc?email[]=1', '/contact-us?q[]=1'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
