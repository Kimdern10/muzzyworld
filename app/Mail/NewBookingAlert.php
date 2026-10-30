<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the hotel a new booking request is waiting to be confirmed,
 * or that a guest cancelled their booking online.
 */
class NewBookingAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking, public bool $cancelledByGuest = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->cancelledByGuest
                ? "Booking {$this->booking->reference} was cancelled by the guest"
                : "New booking request {$this->booking->reference}: {$this->booking->roomType->name}",
            replyTo: [new Address($this->booking->email, $this->booking->guest_name)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-booking-alert');
    }
}
