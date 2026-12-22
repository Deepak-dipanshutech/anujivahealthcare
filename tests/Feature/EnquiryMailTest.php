<?php

namespace Tests\Feature;

use App\Mail\NewEnquiry;
use App\Models\ContactMessage;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Tests\ShopTestCase;

class EnquiryMailTest extends ShopTestCase
{
    public function test_the_contact_form_is_mailed_to_the_shop_inbox_and_saved(): void
    {
        Mail::fake();

        $this->post('/enquiry', ['type' => 'contact', 'name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9876543210', 'subject' => 'Bulk order', 'message' => "Hello\nneed 20 bottles"])
            ->assertSessionHas('success');

        $this->assertSame(1, ContactMessage::count());
        Mail::assertSent(NewEnquiry::class, fn ($mail) => $mail->hasTo('Anujivahealthcarepvtltd@gmail.com') && $mail->hasReplyTo('asha@example.test')
            && str_contains($mail->render(), 'need 20 bottles'));
    }

    public function test_a_consultation_request_without_an_email_is_mailed_too(): void
    {
        Mail::fake();

        $this->post('/enquiry', ['type' => 'consultation', 'name' => 'Ravi', 'phone' => '9876543210', 'message' => 'Call me'])->assertSessionHas('success');

        Mail::assertSent(NewEnquiry::class, fn ($mail) => $mail->hasTo('Anujivahealthcarepvtltd@gmail.com') && str_contains($mail->envelope()->subject, 'Consultation request'));
    }

    public function test_the_address_can_be_changed_in_settings(): void
    {
        Mail::fake();
        Setting::set('enquiry_email', 'office@example.test');

        $this->post('/enquiry', ['type' => 'contact', 'name' => 'Asha', 'email' => 'asha@example.test', 'message' => 'Hi']);

        Mail::assertSent(NewEnquiry::class, fn ($mail) => $mail->hasTo('office@example.test'));
    }

    public function test_a_bot_that_fills_the_hidden_field_sends_nothing(): void
    {
        Mail::fake();

        $this->post('/enquiry', ['type' => 'contact', 'name' => 'Bot', 'email' => 'b@example.test', 'message' => 'spam', 'website' => 'http://spam.test']);

        Mail::assertNothingSent();
        $this->assertSame(0, ContactMessage::count());
    }
}
