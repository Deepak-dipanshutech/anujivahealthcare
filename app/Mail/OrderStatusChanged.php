<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderStatusChanged extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Order '.$this->order->order_number.' '.strtolower(Order::STATUSES[$this->order->order_status] ?? $this->order->order_status));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.status');
    }
}
