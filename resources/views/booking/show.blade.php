@php
    use App\Enums\BookingStatus;
    $s = \App\Models\Setting::values();
    $statusStyles = [
        'pending' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
        'confirmed' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
        'checked_in' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200',
        'checked_out' => 'bg-silver-200 text-silver-700 dark:bg-silver-800 dark:text-silver-200',
        'cancelled' => 'bg-crimson-100 text-crimson-800 dark:bg-crimson-900/40 dark:text-crimson-200',
    ];
@endphp

<x-layouts::site :title="'Booking '.$booking->reference" noindex>
    <x-page-hero eyebrow="Your booking" :title="$booking->status === BookingStatus::Pending ? 'Thank you, '.\Illuminate\Support\Str::of($booking->guest_name)->before(' ').'!' : 'Booking '.$booking->reference"
        :text="$booking->status === BookingStatus::Pending ? 'Your request has been received. We will confirm by email to '.$booking->email.', usually within a few hours.' : null" />

    <section class="py-16 sm:py-20">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
            <div class="lg:col-span-2">
                @if (session('status'))
                    <p class="mb-6 rounded-2xl bg-emerald-50 px-5 py-4 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p class="mb-6 rounded-2xl bg-crimson-50 px-5 py-4 text-crimson-800 dark:bg-crimson-950/40 dark:text-crimson-200">{{ session('error') }}</p>
                @endif

                <div class="card overflow-hidden" data-reveal>
                    <div class="flex flex-col gap-4 border-b border-silver-200 p-6 sm:flex-row sm:items-center sm:justify-between dark:border-silver-800">
                        <div>
                            <p class="field-label">Booking reference</p>
                            <p class="font-display text-4xl font-semibold tracking-wider text-crimson-600 dark:text-crimson-400">{{ $booking->reference }}</p>
                        </div>
                        <span class="self-start rounded-full px-4 py-1.5 text-sm font-medium {{ $statusStyles[$booking->status->value] }}">{{ $booking->status->label() }}</span>
                    </div>
                    <dl class="grid gap-6 p-6 sm:grid-cols-2">
                        <div><dt class="field-label">Room</dt><dd class="font-medium">{{ $booking->roomType->name }}@if ($booking->room && in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true)) · Room {{ $booking->room->number }}@endif</dd></div>
                        <div><dt class="field-label">Guests</dt><dd class="font-medium">{{ $booking->adults }} {{ str('adult')->plural($booking->adults) }}@if ($booking->children), {{ $booking->children }} {{ str('child')->plural($booking->children) }}@endif</dd></div>
                        <div><dt class="field-label">Check-in</dt><dd class="font-medium">{{ $booking->check_in->format('l j F Y') }}<span class="block text-sm font-normal text-silver-500">from {{ \Illuminate\Support\Carbon::parse($s['check_in_time'])->format('g:ia') }}</span></dd></div>
                        <div><dt class="field-label">Check-out</dt><dd class="font-medium">{{ $booking->check_out->format('l j F Y') }}<span class="block text-sm font-normal text-silver-500">by {{ \Illuminate\Support\Carbon::parse($s['check_out_time'])->format('g:ia') }}</span></dd></div>
                        <div><dt class="field-label">Guest</dt><dd class="font-medium">{{ $booking->guest_name }}<span class="block text-sm font-normal text-silver-500">{{ $booking->email }} · {{ $booking->phone }}</span></dd></div>
                        <div><dt class="field-label">Total ({{ $booking->nights }} {{ str('night')->plural($booking->nights) }})</dt><dd class="font-display text-3xl font-semibold">₦{{ number_format($booking->total) }}</dd><dd class="text-sm text-silver-500">Pay at the hotel</dd></div>
                        @if ($booking->special_requests)
                            <div class="sm:col-span-2"><dt class="field-label">Special requests</dt><dd>{{ $booking->special_requests }}</dd></div>
                        @endif
                    </dl>
                    <div class="flex flex-wrap gap-3 border-t border-silver-200 p-6 dark:border-silver-800">
                        @if ($booking->status !== BookingStatus::Cancelled)
                            <a href="{{ $booking->pdfUrl() }}" class="btn-primary"><x-icon name="document" class="size-4" /> Download PDF</a>
                        @endif
                        <a href="{{ route('rooms.index') }}" wire:navigate class="btn-ghost">Browse rooms</a>
                    </div>
                </div>

                @if ($booking->status->guestCanCancel() && $booking->check_in->gte(today()))
                    <details class="mt-8 rounded-2xl border border-silver-200 p-6 dark:border-silver-800">
                        <summary class="cursor-pointer font-medium text-silver-700 dark:text-silver-200">Need to cancel?</summary>
                        <p class="mt-3 text-sm text-silver-600 dark:text-silver-400">You can cancel free of charge before arrival. To change your dates instead, call {{ $s['phone'] }}.</p>
                        <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('booking.cancel', $booking) }}" class="mt-4" onsubmit="return confirm('Cancel booking {{ $booking->reference }}?')">
                            @csrf
                            <button type="submit" class="btn-ghost !border-crimson-300 !text-crimson-700 dark:!text-crimson-300">Cancel my booking</button>
                        </form>
                    </details>
                @endif
            </div>

            <aside class="space-y-6">
                <div class="card zoom-img overflow-hidden">
                    <img src="{{ $booking->roomType->coverUrl(true) }}" alt="{{ $booking->roomType->name }}" class="aspect-[4/3] w-full object-cover" />
                    <div class="p-6">
                        <p class="font-display text-2xl font-semibold">{{ $booking->roomType->name }}</p>
                        <p class="mt-1 text-sm text-silver-500">{{ $booking->roomType->tagline }}</p>
                    </div>
                </div>
                <div class="card p-6 text-sm">
                    <p class="font-display text-xl font-semibold">Need help?</p>
                    <ul class="mt-4 space-y-3 text-silver-600 dark:text-silver-300">
                        <li class="flex gap-3"><x-icon name="phone" class="size-4 text-crimson-500" /> <a href="tel:{{ preg_replace('/\s+/', '', $s['phone']) }}">{{ $s['phone'] }}</a></li>
                        <li class="flex gap-3"><x-icon name="mail" class="size-4 text-crimson-500" /> <a href="mailto:{{ $s['email'] }}" class="break-all">{{ $s['email'] }}</a></li>
                        <li class="flex gap-3"><x-icon name="map-pin" class="size-4 shrink-0 text-crimson-500" /> {{ \App\Models\Setting::address() }}</li>
                    </ul>
                    <p class="mt-4 text-xs text-silver-500">Keep this page's link private: anyone with it can see your booking.</p>
                </div>
            </aside>
        </div>
    </section>
</x-layouts::site>
