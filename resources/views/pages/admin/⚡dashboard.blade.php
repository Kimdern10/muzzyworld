<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Room;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component
{
    public function with(): array
    {
        $today = today()->toDateString();
        $rooms = Room::query()->where('is_available', true)->count();
        $occupied = Booking::query()->overlapping(today(), today()->addDay())->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])->count();

        return [
            'arrivals' => Booking::query()->with('roomType', 'room')->whereDate('check_in', $today)->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed, BookingStatus::CheckedIn])->orderBy('guest_name')->get(),
            'departures' => Booking::query()->with('roomType', 'room')->whereDate('check_out', $today)->whereIn('status', [BookingStatus::CheckedIn, BookingStatus::CheckedOut])->orderBy('guest_name')->get(),
            'pending' => Booking::query()->with('roomType')->where('status', BookingStatus::Pending)->orderBy('check_in')->take(8)->get(),
            'inHouse' => Booking::query()->where('status', BookingStatus::CheckedIn)->count(),
            'occupancy' => $rooms > 0 ? (int) round($occupied / $rooms * 100) : 0,
            'monthRevenue' => (int) Booking::query()->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::CheckedOut])->whereBetween('check_in', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])->sum('total'),
            'unread' => Enquiry::query()->whereNull('read_at')->count(),
        ];
    }
};
?>

<div class="space-y-8">
    <div>
        <flux:heading size="xl">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ str(auth()->user()->name)->before(' ') }}</flux:heading>
        <flux:text>{{ now()->format('l j F Y') }}</flux:text>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Occupancy tonight', $occupancy.'%', 'chart-pie'],
            ['Guests in house', $inHouse, 'users'],
            ['Awaiting confirmation', $pending->count(), 'clock'],
            ['Booked this month', '₦'.number_format($monthRevenue), 'banknotes'],
        ] as [$label, $value, $icon])
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex items-center justify-between">
                    <flux:text>{{ $label }}</flux:text>
                    <flux:icon :name="$icon" class="size-5 text-accent-content" />
                </div>
                <p class="mt-2 text-3xl font-semibold">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    @if ($unread)
        <flux:callout icon="inbox" color="amber">
            <flux:callout.heading>You have {{ $unread }} unread {{ str('enquiry')->plural($unread) }}</flux:callout.heading>
            <x-slot name="actions"><flux:button size="sm" :href="route('admin.enquiries')" wire:navigate>Read now</flux:button></x-slot>
        </flux:callout>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        @foreach (['Arriving today' => $arrivals, 'Leaving today' => $departures] as $heading => $list)
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <flux:heading>{{ $heading }}</flux:heading>
                    <flux:badge size="sm">{{ $list->count() }}</flux:badge>
                </div>
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($list as $booking)
                        <li>
                            <a href="{{ route('admin.bookings.show', $booking) }}" wire:navigate class="flex items-center justify-between gap-4 px-5 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                <span>
                                    <span class="block font-medium">{{ $booking->guest_name }}</span>
                                    <span class="text-sm text-zinc-500">{{ $booking->roomType->name }}{{ $booking->room ? ' · Room '.$booking->room->number : '' }} · {{ $booking->reference }}</span>
                                </span>
                                <flux:badge size="sm" :color="$booking->status->color()">{{ $booking->status->label() }}</flux:badge>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-zinc-500">Nobody today.</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
    </div>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
            <flux:heading>Waiting for you to confirm</flux:heading>
            <flux:button size="sm" variant="ghost" :href="route('admin.bookings', ['status' => 'pending'])" wire:navigate>See all</flux:button>
        </div>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($pending as $booking)
                <li>
                    <a href="{{ route('admin.bookings.show', $booking) }}" wire:navigate class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800">
                        <span><span class="font-medium">{{ $booking->guest_name }}</span> <span class="text-sm text-zinc-500">· {{ $booking->roomType->name }}</span></span>
                        <span class="text-sm text-zinc-500">{{ $booking->check_in->format('D j M') }} → {{ $booking->check_out->format('D j M') }} · ₦{{ number_format($booking->total) }}</span>
                    </a>
                </li>
            @empty
                <li class="px-5 py-6 text-sm text-zinc-500">All booking requests have been handled.</li>
            @endforelse
        </ul>
    </div>
</div>
