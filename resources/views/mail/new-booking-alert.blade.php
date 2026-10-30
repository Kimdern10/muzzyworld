<x-mail::message>
@if ($cancelledByGuest)
# Booking cancelled: {{ $booking->reference }}

**{{ $booking->guest_name }}** cancelled their **{{ $booking->roomType->name }}** booking online. The room is free again for these dates.
@else
# New booking request: {{ $booking->reference }}

**{{ $booking->guest_name }}** would like to book a **{{ $booking->roomType->name }}**@if ($booking->room) (room {{ $booking->room->number }} is held)@endif.
@endif

<x-mail::table>
| | |
|:--|:--|
| Check-in | {{ $booking->check_in->format('D j M Y') }} |
| Check-out | {{ $booking->check_out->format('D j M Y') }} ({{ $booking->nights }} {{ str('night')->plural($booking->nights) }}) |
| Guests | {{ $booking->adults }} adults, {{ $booking->children }} children |
| Total | ₦{{ number_format($booking->total) }} |
| Phone | {{ $booking->phone }} |
| Email | {{ $booking->email }} |
| Arrival time | {{ $booking->arrival_time ?: 'Not given' }} |
</x-mail::table>

@if ($booking->special_requests)
**Special requests:** {{ $booking->special_requests }}
@endif

<x-mail::button :url="route('admin.bookings.show', $booking)">
Open in admin
</x-mail::button>
</x-mail::message>
