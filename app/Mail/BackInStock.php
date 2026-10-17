<?php

namespace App\Mail;

use App\Models\RestockSubscription;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

class BackInStock extends Mailable
{
    public function __construct(public RestockSubscription $subscription, public int $deliveryId) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subscription->variant->product->name.' is available again — demo store');
    }

    public function headers(): Headers
    {
        return new Headers(messageId: 'tabletop-delivery-'.$this->deliveryId.'@tabletop-supply.invalid');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.back-in-stock', with: [
            'variant' => $this->subscription->variant,
            'unsubscribeUrl' => URL::signedRoute('restock.unsubscribe', ['subscription' => $this->subscription->id, 'cycle' => $this->subscription->cycle]),
        ]);
    }
}
