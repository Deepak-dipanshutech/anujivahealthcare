<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class RateLimitTest extends ShopTestCase
{
    public function test_searching_does_not_use_up_the_login_or_checkout_limit(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->get('/search/suggest?q=juice')->assertOk();
        }

        $this->post('/login', [])->assertStatus(302);
        $this->post('/checkout', [])->assertStatus(302);
    }

    public function test_each_limit_still_holds_on_its_own(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', [])->assertStatus(302);
        }

        $this->post('/login', [])->assertStatus(429);
        $this->post('/register', [])->assertStatus(302);
    }
}
