<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\ShopTestCase;

/** The offer popup: an image uploaded in admin, shown over the home page. */
class OfferPopupTest extends ShopTestCase
{
    public function test_the_home_page_has_the_popup_when_an_offer_image_is_set(): void
    {
        Setting::set('offer_popup', 'offers/new-year.webp');

        $this->get('/')->assertOk()
            ->assertSee('<dialog class="offer-pop"', false)
            ->assertSee('uploads/offers/new-year.webp', false)
            ->assertSee('aria-label="Close offer"', false);
        $this->get('/shop')->assertDontSee('offer-pop', false);
    }

    public function test_there_is_no_popup_without_an_offer_image(): void
    {
        $this->get('/')->assertOk()->assertDontSee('offer-pop', false);
    }

    public function test_admin_can_upload_the_offer_image(): void
    {
        Storage::fake('uploads');

        Livewire::actingAs($this->admin())->test(ManageSettings::class)
            ->fillForm(['offer_popup' => UploadedFile::fake()->image('offer.jpg', 1600, 900)])
            ->call('save')->assertHasNoFormErrors();

        $path = Setting::get('offer_popup');
        $this->assertStringStartsWith('offers/', (string) $path);
        Storage::disk('uploads')->assertExists($path);
    }
}
