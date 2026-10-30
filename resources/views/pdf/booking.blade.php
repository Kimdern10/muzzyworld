@php($s = \App\Models\Setting::values())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Booking {{ $booking->reference }}</title>
    <style>
        @page { margin: 0; }
        body { font-family: DejaVu Sans, sans-serif; color: #1a1c20; font-size: 12px; margin: 0; }
        .band { background: #0e0f11; color: #fff; padding: 28px 40px; }
        .band table { width: 100%; }
        .brand { font-family: DejaVu Sans, sans-serif; font-size: 26px; font-weight: bold; font-style: italic; color: #fff; }
        .brand span { color: #ff3b47; }
        .brand em { font-size: 12px; font-style: normal; letter-spacing: 3px; text-transform: uppercase; color: #d7192a; background: #f5c400; padding: 3px 8px; vertical-align: middle; }
        .sub { font-size: 9px; letter-spacing: 4px; color: #a0a6b0; text-transform: uppercase; }
        .stripe { height: 5px; background: #c8102e; }
        .wrap { padding: 32px 40px; }
        h1 { font-family: DejaVu Serif, serif; font-size: 22px; margin: 0 0 4px; }
        .ref { font-size: 28px; font-weight: bold; color: #a90d27; letter-spacing: 3px; }
        .status { display: inline-block; padding: 4px 12px; border-radius: 12px; background: #eef0f3; font-size: 11px; }
        table.details { width: 100%; border-collapse: collapse; margin-top: 22px; }
        table.details td { padding: 10px 0; border-bottom: 1px solid #dde0e5; vertical-align: top; }
        table.details td.label { width: 34%; color: #60656f; font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase; }
        .total td { font-size: 16px; font-weight: bold; border-bottom: 0 !important; }
        .note { margin-top: 24px; padding: 14px 16px; background: #f7f8fa; border-left: 3px solid #c8102e; font-size: 11px; color: #474b53; }
        .footer { position: absolute; bottom: 0; left: 0; right: 0; padding: 18px 40px; background: #f7f8fa; font-size: 10px; color: #60656f; }
    </style>
</head>
<body>
    <div class="band">
        <table><tr>
            <td><div class="brand"><span>M</span>uzzy <em>World</em></div><div class="sub">Nibo · Awka South</div></td>
            <td style="text-align:right; color:#a0a6b0; font-size:10px;">{{ $s['phone'] }}<br>{{ $s['email'] }}</td>
        </tr></table>
    </div>
    <div class="stripe"></div>

    <div class="wrap">
        <h1>Booking confirmation</h1>
        <table style="width:100%"><tr>
            <td><div class="ref">{{ $booking->reference }}</div></td>
            <td style="text-align:right"><span class="status">{{ $booking->status->label() }}</span></td>
        </tr></table>

        <table class="details">
            <tr><td class="label">Guest</td><td>{{ $booking->guest_name }}<br><span style="color:#60656f">{{ $booking->email }} · {{ $booking->phone }}</span></td></tr>
            <tr><td class="label">Room</td><td>{{ $booking->roomType->name }}@if ($booking->room && $booking->status !== \App\Enums\BookingStatus::Pending) · Room {{ $booking->room->number }}@endif</td></tr>
            <tr><td class="label">Check-in</td><td>{{ $booking->check_in->format('l j F Y') }}, from {{ \Illuminate\Support\Carbon::parse($s['check_in_time'])->format('g:ia') }}</td></tr>
            <tr><td class="label">Check-out</td><td>{{ $booking->check_out->format('l j F Y') }}, by {{ \Illuminate\Support\Carbon::parse($s['check_out_time'])->format('g:ia') }}</td></tr>
            <tr><td class="label">Nights</td><td>{{ $booking->nights }}</td></tr>
            <tr><td class="label">Guests</td><td>{{ $booking->adults }} adult(s), {{ $booking->children }} child(ren)</td></tr>
            @if ($booking->special_requests)
                <tr><td class="label">Special requests</td><td>{{ $booking->special_requests }}</td></tr>
            @endif
            <tr class="total"><td class="label">Total</td><td>NGN {{ number_format($booking->total) }}</td></tr>
        </table>

        <div class="note">
            Payment is made at the hotel on arrival by card, bank transfer or cash. Please bring a valid photo ID.
            @if ($booking->status === \App\Enums\BookingStatus::Pending)
                <br><strong>This booking is awaiting confirmation by the hotel.</strong>
            @endif
        </div>
    </div>

    <div class="footer">
        {{ $s['hotel_name'] }} · {{ \App\Models\Setting::address() }} · Issued {{ now()->format('j M Y, g:ia') }}
    </div>
</body>
</html>
