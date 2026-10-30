@php($hotel = \App\Models\Setting::get('hotel_name'))
<x-mail::message>
@if ($booking->status === \App\Enums\BookingStatus::Confirmed)
# Your stay is confirmed

Dear {{ $booking->guest_name }}, we're delighted to confirm your booking at **{{ $hotel }}**. Your confirmation is attached as a PDF.

<x-mail::panel>
**Reference:** {{ $booking->reference }}<br>
**Room:** {{ $booking->roomType->name }}<br>
**Check-in:** {{ $booking->check_in->format('D j M Y') }} from {{ \App\Models\Setting::get('check_in_time') }}<br>
**Check-out:** {{ $booking->check_out->format('D j M Y') }} by {{ \App\Models\Setting::get('check_out_time') }}<br>
**Total:** ₦{{ number_format($booking->total) }}, payable at the hotel
</x-mail::panel>

We look forward to welcoming you to {{ \App\Models\Setting::address() }}.
@else
# Your booking has been cancelled

Dear {{ $booking->guest_name }}, your booking **{{ $booking->reference }}** for {{ $booking->check_in->format('j M Y') }} has been cancelled. If this is a mistake or you'd like other dates, just reply to this email or call {{ \App\Models\Setting::get('phone') }}.
@endif

<x-mail::button :url="$booking->confirmationUrl()" color="error">
View my booking
</x-mail::button>

Warm regards,<br>
{{ $hotel }}
</x-mail::message>
