<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Setting;
use Tests\ShopTestCase;

class ContactPageTest extends ShopTestCase
{
    public function test_page_shows_the_office_details_and_the_form(): void
    {
        $response = $this->get('/contact-us')->assertOk()
            ->assertSee('Get in Touch With Us')
            ->assertSee('Opposite Delta-01 Metro Station')
            ->assertSee('+91 9821493222')
            ->assertSee('contact@anujivahealthcare.com');
        foreach (['name', 'email', 'phone', 'subject', 'message'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }
    }

    public function test_admin_details_replace_the_defaults(): void
    {
        Setting::set('contact_phone', '+91 90000 00000');

        $this->get('/contact-us')->assertSee('+91 90000 00000')->assertDontSee('+91 9821493222');
    }

    public function test_admin_settings_offers_the_contact_page_details(): void
    {
        $admin = $this->customer();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->get('/admin/manage-settings')->assertOk()
            ->assertSee('Corporate office address')
            ->assertSee('Customer care hours');
    }

    public function test_contact_message_needs_an_email_but_not_a_phone(): void
    {
        $this->post('/enquiry', ['type' => 'contact', 'name' => 'No Email', 'phone' => '9876543210', 'message' => 'Hi'])
            ->assertSessionHasErrors('email');
        $this->post('/enquiry', ['type' => 'contact', 'name' => 'No Phone', 'email' => 'a@example.test', 'message' => 'Hi'])
            ->assertSessionHasNoErrors();
        $this->post('/enquiry', ['type' => 'contact', 'name' => 'Spaced', 'email' => 'b@example.test', 'phone' => '+91 98765 43210', 'message' => 'Hi'])
            ->assertSessionHasNoErrors();

        $this->assertSame('9876543210', ContactMessage::where('name', 'Spaced')->value('phone'));
        $this->assertSame(2, ContactMessage::count());
    }

    public function test_consultation_still_needs_a_phone(): void
    {
        $this->post('/enquiry', ['type' => 'consultation', 'name' => 'Asha', 'email' => 'a@example.test', 'message' => 'Hi'])
            ->assertSessionHasErrors('phone');
    }
}
