<?php

namespace App\Http\Controllers;

use App\Actions\UpdateBookingStatus;
use App\Enums\BookingStatus;
use App\Mail\NewBookingAlert;
use App\Models\Booking;
use App\Models\Setting;
use App\Support\BookingPdf;
use App\Support\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The guest's private booking pages. Links are signed, so only someone with
 * the link from their email (or from "Manage my booking") can open them.
 */
class BookingController extends Controller
{
    public function show(Booking $booking): View
    {
        return view('booking.show', ['booking' => $booking->load('roomType.photos', 'room')]);
    }

    public function pdf(Booking $booking): Response
    {
        return BookingPdf::make($booking)->download(BookingPdf::filename($booking));
    }

    public function cancel(Booking $booking, UpdateBookingStatus $updateStatus): RedirectResponse
    {
        if (! $booking->status->guestCanCancel() || $booking->check_in->lt(today())) {
            return redirect($booking->confirmationUrl())->with('error', 'This booking can no longer be cancelled online. Please call us.');
        }

        $updateStatus->handle($booking, BookingStatus::Cancelled);

        // Let the hotel know the room has been freed.
        Mailer::send(Setting::get('notification_email'), new NewBookingAlert($booking->load('roomType', 'room'), cancelledByGuest: true));

        return redirect($booking->confirmationUrl())->with('status', 'Your booking has been cancelled. We have emailed you a confirmation.');
    }
}
