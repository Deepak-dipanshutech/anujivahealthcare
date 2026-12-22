<?php

namespace Tests\Feature;

use Tests\ShopTestCase;

class NoIndexTest extends ShopTestCase
{
    public function test_the_test_subdomain_tells_search_engines_to_stay_away(): void
    {
        $this->get('https://anujivahealthcare.nestproproperty.com/')
            ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_the_real_domain_stays_indexable(): void
    {
        $response = $this->get('https://anujivahealthcare.com/')->assertOk();
        $this->assertFalse($response->headers->has('X-Robots-Tag'));
        $response->assertDontSee('name="robots"', false);
    }

    public function test_the_admin_login_on_the_test_subdomain_is_not_indexable_either(): void
    {
        $this->get('https://anujivahealthcare.nestproproperty.com/admin/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
