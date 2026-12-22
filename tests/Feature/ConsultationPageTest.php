<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\HomeSection;
use App\Models\Setting;
use Tests\ShopTestCase;

class ConsultationPageTest extends ShopTestCase
{
    public function test_page_shows_the_section_text_form_and_whatsapp(): void
    {
        HomeSection::updateOrCreate(['key' => 'consultation'], ['eyebrow' => 'Expert guidance', 'heading' => 'Talk to our doctors', 'subheading' => 'Advice from home.']);
        Setting::set('whatsapp_number', '919800000000');

        $response = $this->get('/consultation')->assertOk()
            ->assertSee('Talk to our doctors')
            ->assertSee('Advice from home.')
            ->assertSee('https://wa.me/919800000000', false)
            ->assertSee('value="consultation"', false);
        foreach (['name', 'phone', 'email', 'subject', 'message'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }
    }

    public function test_call_back_accepts_a_number_typed_with_country_code(): void
    {
        $this->post('/enquiry', ['type' => 'consultation', 'name' => 'Asha', 'phone' => '+91 98765 43210', 'message' => 'Hi'])
            ->assertSessionHasNoErrors();

        $this->assertSame('9876543210', ContactMessage::where('name', 'Asha')->value('phone'));
    }
}
