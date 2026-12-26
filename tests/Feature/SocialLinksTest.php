<?php

namespace Tests\Feature;

use App\Models\Setting;
use Tests\ShopTestCase;

/** Footer shows an icon link for each social page set in admin, and nothing for the empty ones. */
class SocialLinksTest extends ShopTestCase
{
    public function test_footer_shows_instagram_and_facebook_icons_that_open_the_pages(): void
    {
        Setting::set('instagram_url', 'https://www.instagram.com/anujivahealthcare/?hl=en');
        Setting::set('facebook_url', 'https://www.facebook.com/profile.php?id=61566283690315');

        foreach (['/', '/shop', '/contact-us'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('href="https://www.instagram.com/anujivahealthcare/?hl=en"', false)
                ->assertSee('aria-label="Instagram"', false)
                ->assertSee('href="https://www.facebook.com/profile.php?id=61566283690315"', false)
                ->assertSee('aria-label="Facebook"', false);
        }
    }

    public function test_an_empty_social_setting_shows_no_icon(): void
    {
        Setting::set('instagram_url', '');
        Setting::set('facebook_url', '');
        Setting::set('youtube_url', '');

        $this->get('/')->assertOk()
            ->assertDontSee('aria-label="Instagram"', false)
            ->assertDontSee('aria-label="Facebook"', false)
            ->assertDontSee('aria-label="YouTube"', false);
    }
}
