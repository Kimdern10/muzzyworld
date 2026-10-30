<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Availability calendar')] class extends Component
{
    #[Url]
    public string $month = '';

    public function mount(): void
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $this->month)) {
            $this->month = today()->format('Y-m');
        }
    }

    public function move(int $months): void
    {
        $this->month = CarbonImmutable::createFromFormat('!Y-m', $this->month)->addMonths($months)->format('Y-m');
    }

    public function with(): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $this->month)->startOfMonth();
        $end = $start->endOfMonth()->startOfDay();
        $days = collect(range(0, $end->day - 1))->map(fn (int $i): CarbonImmutable => $start->addDays($i));

        $bookings = Booking::query()
            ->whereNotNull('room_id')
            ->whereIn('status', [...BookingStatus::holding(), BookingStatus::CheckedOut])
            ->whereDate('check_in', '<=', $end->toDateString())
            ->whereDate('check_out', '>', $start->toDateString())
            ->get(['id', 'reference', 'room_id', 'status', 'check_in', 'check_out', 'guest_name']);

        // [room id][Y-m-d] => booking for that night
        $nights = [];

        foreach ($bookings as $booking) {
            for ($night = $booking->check_in; $night->lt($booking->check_out); $night = $night->addDay()) {
                $nights[$booking->room_id][$night->toDateString()] = $booking;
            }
        }

        return [
            'start' => $start,
            'days' => $days,
            'rooms' => Room::query()->with('roomType')->orderBy('room_type_id')->orderBy('number')->get()->groupBy('room_type_id'),
            'nights' => $nights,
        ];
    }
};
?>

@php
    $colors = [
        'pending' => 'bg-amber-400 text-amber-950',
        'confirmed' => 'bg-emerald-500 text-white',
        'checked_in' => 'bg-sky-500 text-white',
        'checked_out' => 'bg-zinc-400 text-white dark:bg-zinc-600',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Availability calendar</flux:heading>
            <flux:text>Each row is a room; each coloured square is a booked night. Click one to open the booking.</flux:text>
        </div>
        <div class="flex items-center gap-2">
            <flux:button size="sm" icon="chevron-left" wire:click="move(-1)" aria-label="Previous month" />
            <span class="w-36 text-center font-medium">{{ $start->format('F Y') }}</span>
            <flux:button size="sm" icon="chevron-right" wire:click="move(1)" aria-label="Next month" />
        </div>
    </div>

    <div class="flex flex-wrap gap-4 text-xs">
        @foreach (['pending' => 'Awaiting confirmation', 'confirmed' => 'Confirmed', 'checked_in' => 'Checked in', 'checked_out' => 'Checked out'] as $status => $label)
            <span class="flex items-center gap-2"><span class="size-3 rounded {{ $colors[$status] }}"></span>{{ $label }}</span>
        @endforeach
        <span class="flex items-center gap-2"><span class="size-3 rounded border border-dashed border-zinc-400"></span>Out of service</span>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700" wire:loading.class="opacity-60">
        <table class="border-collapse text-xs">
            <thead class="sticky top-0 bg-zinc-50 dark:bg-zinc-900">
                <tr>
                    <th class="sticky left-0 z-10 min-w-28 bg-zinc-50 px-3 py-2 text-left font-medium dark:bg-zinc-900">Room</th>
                    @foreach ($days as $day)
                        <th @class(['w-8 min-w-8 px-0 py-2 text-center font-normal', 'text-accent-content font-semibold' => $day->isToday(), 'text-zinc-400' => $day->isWeekend() && ! $day->isToday()])>
                            <span class="block text-[0.6rem] uppercase">{{ $day->format('D')[0] }}</span>{{ $day->day }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rooms as $group)
                    <tr><td colspan="{{ $days->count() + 1 }}" class="sticky left-0 bg-zinc-100 px-3 py-1.5 font-semibold dark:bg-zinc-800">{{ $group->first()->roomType->name }}</td></tr>
                    @foreach ($group as $room)
                        <tr class="border-t border-zinc-100 dark:border-zinc-800">
                            <td class="sticky left-0 z-10 bg-white px-3 py-1 dark:bg-zinc-900">{{ $room->number }}</td>
                            @foreach ($days as $day)
                                @php($booking = $nights[$room->id][$day->toDateString()] ?? null)
                                <td class="p-0.5">
                                    @if ($booking)
                                        <a href="{{ route('admin.bookings.show', $booking) }}" wire:navigate title="{{ $booking->reference }} · {{ $booking->guest_name }}"
                                            class="block h-6 rounded {{ $colors[$booking->status->value] }} {{ $booking->check_in->isSameDay($day) ? 'ml-1' : '' }}"></a>
                                    @elseif (! $room->is_available)
                                        <span class="block h-6 rounded border border-dashed border-zinc-400"></span>
                                    @else
                                        <span @class(['block h-6 rounded', 'bg-zinc-50 dark:bg-zinc-800/60' => ! $day->isToday(), 'bg-red-50 dark:bg-red-950/40' => $day->isToday()])></span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
