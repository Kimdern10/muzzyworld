@php($hotel = \App\Models\Setting::get('hotel_name'))
<x-mail::message>
# Thank you, {{ $booking->guest_name }}

We've received your booking request at **{{ $hotel }}**. Our reservations team will confirm it by email shortly, usually within a few hours.

<x-mail::panel>
**Booking reference:** {{ $booking->reference }}<br>
**Room:** {{ $booking->roomType->name }}<br>
**Check-in:** {{ $booking->check_in->format('D j M Y') }} from {{ \App\Models\Setting::get('check_in_time') }}<br>
**Check-out:** {{ $booking->check_out->format('D j M Y') }} by {{ \App\Models\Setting::get('check_out_time') }}<br>
**Guests:** {{ $booking->adults }} {{ str('adult')->plural($booking->adults) }}@if ($booking->children), {{ $booking->children }} {{ str('child')->plural($booking->children) }}@endif<br>
**Total for {{ $booking->nights }} {{ str('night')->plural($booking->nights) }}:** ₦{{ number_format($booking->total) }} (pay at the hotel)
</x-mail::panel>

<x-mail::button :url="$booking->confirmationUrl()" color="error">
View my booking
</x-mail::button>

You can also look up your booking any time on our website under **Manage my booking**, using your reference and this email address.

Questions? Reply to this email or call {{ \App\Models\Setting::get('phone') }}.

Warm regards,<br>
{{ $hotel }}
</x-mail::message>
