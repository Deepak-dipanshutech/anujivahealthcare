<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Mail\NewEnquiry;
use App\Models\HomeSection;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function contact()
    {
        return view('contact');
    }

    public function consultation()
    {
        return view('consultation', ['section' => HomeSection::where('key', 'consultation')->first()]);
    }

    public function store(Request $request)
    {
        // Honeypot: people never see this field, form bots fill it.
        if (filled($request->input('website'))) {
            return back();
        }

        // The contact form asks for an email and takes a phone number if offered; a call back needs the number.
        $contact = $request->input('type') === 'contact';
        if (is_string($request->input('phone'))) {
            // People type +91, spaces or a leading zero.
            $request->merge(['phone' => preg_replace('/^(\+91|0|91(?=\d{10}$))/', '', preg_replace('/[\s-]/', '', $request->input('phone')))]);
        }

        $enquiry = ContactMessage::create($request->validate([
            'type' => 'required|in:contact,consultation',
            'name' => 'required|string|max:100',
            'phone' => [$contact ? 'nullable' : 'required', 'regex:/^[6-9]\d{9}$/'],
            'email' => [$contact ? 'required' : 'nullable', 'email', 'max:150'],
            'subject' => 'nullable|string|max:150',
            'message' => 'required|string|max:2000',
        ], ['phone.regex' => 'Enter a 10 digit mobile number.']));

        // Sent after the page is returned, so a slow or broken mail server never blocks the form.
        dispatch(function () use ($enquiry) {
            try {
                Mail::to(Setting::get('enquiry_email', Setting::ENQUIRY_EMAIL))->send(new NewEnquiry($enquiry));
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();

        return back()->with('success', 'Thank you. Our team will contact you shortly.');
    }
}
