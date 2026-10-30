<x-mail::message>
# {{ $enquiry->type === 'event' ? 'New event enquiry' : 'New message from the website' }}

<x-mail::table>
| | |
|:--|:--|
| Name | {{ $enquiry->name }} |
| Email | {{ $enquiry->email }} |
| Phone | {{ $enquiry->phone ?: 'Not given' }} |
@if ($enquiry->type === 'event')
| Event | {{ $enquiry->event_type }} |
| Date | {{ $enquiry->event_date?->format('D j M Y') ?? 'Not decided' }} |
| Guests | {{ $enquiry->guests ?? 'Not given' }} |
@else
| Subject | {{ $enquiry->subject ?: 'None' }} |
@endif
</x-mail::table>

{{ $enquiry->message }}

<x-mail::button :url="route('admin.enquiries')">
Open enquiries
</x-mail::button>
</x-mail::message>
