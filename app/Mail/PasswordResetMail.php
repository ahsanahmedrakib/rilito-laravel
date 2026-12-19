<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Customer $customer, public string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset your Rilito password',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-reset',
            with: [
                'customer' => $this->customer,
                'url' => url('/reset-password/'.$this->token).'?email='.urlencode($this->customer->email),
            ],
        );
    }
}
