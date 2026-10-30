<?php

namespace App\Support;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

/**
 * The printable booking confirmation, used for the download link and the confirmation email.
 */
class BookingPdf
{
    public static function make(Booking $booking): DomPdf
    {
        $booking->loadMissing('roomType', 'room');

        return Pdf::loadView('pdf.booking', ['booking' => $booking])->setPaper('a4');
    }

    public static function filename(Booking $booking): string
    {
        return "muzzy-world-booking-{$booking->reference}.pdf";
    }
}
