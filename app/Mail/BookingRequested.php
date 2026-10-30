<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the guest straight after they request a booking.
 */
class BookingRequested extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "We've received your booking request ({$this->booking->reference})",
            replyTo: [new Address(Setting::get('email'), Setting::get('hotel_name'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.booking-requested');
    }
}
