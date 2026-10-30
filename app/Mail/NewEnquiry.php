<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Forwards a contact or event hall enquiry to the hotel.
 */
class NewEnquiry extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        $subject = $this->enquiry->type === 'event'
            ? "Event enquiry: {$this->enquiry->event_type} from {$this->enquiry->name}"
            : 'Website message: '.($this->enquiry->subject ?: "from {$this->enquiry->name}");

        return new Envelope(
            subject: $subject,
            replyTo: [new Address($this->enquiry->email, $this->enquiry->name)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-enquiry');
    }
}
