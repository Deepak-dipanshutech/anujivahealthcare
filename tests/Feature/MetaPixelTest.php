<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use Livewire\Livewire;
use Tests\ShopTestCase;

/** Meta (Facebook) Pixel: on when an ID is set in admin, and never where the address holds a secret. */
class MetaPixelTest extends ShopTestCase
{
    public function test_shop_pages_send_a_page_view_to_the_pixel_set_in_admin(): void
    {
        Setting::set('meta_pixel_id', '1722843485897619');

        foreach (['/', '/shop', '/cart'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('https://connect.facebook.net/en_US/fbevents.js', false)
                ->assertSee("fbq('init', '1722843485897619');", false)
                ->assertSee("fbq('track', 'PageView');", false)
                ->assertSee('https://www.facebook.com/tr?id=1722843485897619&ev=PageView&noscript=1', false);
        }
    }

    public function test_there_is_no_pixel_without_an_id(): void
    {
        $this->get('/')->assertOk()->assertDontSee('fbq(', false)->assertDontSee('facebook.com/tr', false);
    }

    public function test_the_password_reset_link_is_never_sent_to_meta(): void
    {
        Setting::set('meta_pixel_id', '1722843485897619');

        $this->get('/reset-password/secret-token?email=a@example.test')->assertOk()
            ->assertDontSee('fbq(', false)->assertDontSee('facebook.com/tr', false);
    }

    public function test_admin_can_set_the_pixel_id_and_only_digits_are_accepted(): void
    {
        $page = Livewire::actingAs($this->admin())->test(ManageSettings::class);

        $page->fillForm(['meta_pixel_id' => "1'); alert(1);//"])->call('save')->assertHasFormErrors(['meta_pixel_id']);
        $page->fillForm(['meta_pixel_id' => '1722843485897619'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('1722843485897619', Setting::get('meta_pixel_id'));
    }
}
