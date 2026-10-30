<?php

namespace App\Mail;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Setting;
use App\Support\BookingPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the guest their booking was confirmed (with the PDF attached) or cancelled.
 */
class BookingStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        $subject = $this->booking->status === BookingStatus::Confirmed
            ? "Your booking is confirmed ({$this->booking->reference})"
            : "Your booking {$this->booking->reference} has been cancelled";

        return new Envelope(
            subject: $subject,
            replyTo: [new Address(Setting::get('email'), Setting::get('hotel_name'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.booking-status-updated');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($this->booking->status !== BookingStatus::Confirmed) {
            return [];
        }

        return [
            Attachment::fromData(fn (): string => BookingPdf::make($this->booking)->output(), BookingPdf::filename($this->booking))
                ->withMime('application/pdf'),
        ];
    }
}
