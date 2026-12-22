<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Goes to the shop's own inbox when someone sends the contact or the consultation form. */
class NewEnquiry extends Mailable
{
    public function __construct(public ContactMessage $enquiry) {}

    public function envelope(): Envelope
    {
        $kind = $this->enquiry->type === 'consultation' ? 'Consultation request' : 'Contact enquiry';

        return new Envelope(
            // Reply goes straight to the customer when they left an e-mail address.
            replyTo: $this->enquiry->email ? [new Address($this->enquiry->email, $this->enquiry->name)] : [],
            subject: $kind.' from '.$this->enquiry->name,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.enquiry');
    }
}
