<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class OrderConfirmation extends Mailable
{
    public function __construct(public Order $order, public int $deliveryId) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Demo order '.$this->order->number.' — Tabletop Supply');
    }

    public function headers(): Headers
    {
        return new Headers(messageId: 'tabletop-delivery-'.$this->deliveryId.'@tabletop-supply.invalid');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order-confirmation');
    }
}
