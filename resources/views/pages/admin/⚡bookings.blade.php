<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Bookings')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $when = 'upcoming';

    public function updating(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $bookings = Booking::query()
            ->with('roomType', 'room', 'confirmedBy')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($q) => $q->where('reference', 'like', $term)->orWhere('guest_name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->when(BookingStatus::tryFrom($this->status), fn ($query, $status) => $query->where('status', $status))
            ->when($this->when === 'upcoming', fn ($query) => $query->whereDate('check_out', '>=', today()->toDateString())->orderBy('check_in'))
            ->when($this->when === 'past', fn ($query) => $query->whereDate('check_out', '<', today()->toDateString())->orderByDesc('check_in'))
            ->when($this->when === 'all', fn ($query) => $query->latest())
            ->paginate(20);

        return ['bookings' => $bookings];
    }
};
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Bookings</flux:heading>
            <flux:text>Confirm requests, check guests in and out, or cancel.</flux:text>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Reference, name, email or phone" />
        <flux:select wire:model.live="status">
            <flux:select.option value="">All statuses</flux:select.option>
            @foreach (BookingStatus::cases() as $case)
                <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="when">
            <flux:select.option value="upcoming">Current & upcoming</flux:select.option>
            <flux:select.option value="past">Past stays</flux:select.option>
            <flux:select.option value="all">All (newest first)</flux:select.option>
        </flux:select>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-zinc-50 text-xs text-zinc-500 uppercase dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3 font-medium">Reference</th>
                    <th class="px-4 py-3 font-medium">Guest</th>
                    <th class="px-4 py-3 font-medium">Room</th>
                    <th class="px-4 py-3 font-medium">Stay</th>
                    <th class="px-4 py-3 font-medium">Total</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($bookings as $booking)
                    <tr wire:key="booking-{{ $booking->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-800/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.bookings.show', $booking) }}" wire:navigate class="font-mono font-medium text-accent-content hover:underline">{{ $booking->reference }}</a></td>
                        <td class="px-4 py-3"><span class="block font-medium">{{ $booking->guest_name }}</span><span class="text-zinc-500">{{ $booking->phone }}</span></td>
                        <td class="px-4 py-3">{{ $booking->roomType->name }}<span class="block text-zinc-500">{{ $booking->room ? 'Room '.$booking->room->number : 'No room' }}</span></td>
                        <td class="px-4 py-3">{{ $booking->check_in->format('j M') }} → {{ $booking->check_out->format('j M Y') }}<span class="block text-zinc-500">{{ $booking->nights }} {{ str('night')->plural($booking->nights) }}</span></td>
                        <td class="px-4 py-3">₦{{ number_format($booking->total) }}</td>
                        <td class="px-4 py-3">
                            <flux:badge size="sm" :color="$booking->status->color()">{{ $booking->status->label() }}</flux:badge>
                            @if ($booking->confirmedBy)<span class="mt-1 block text-xs text-zinc-500">by {{ $booking->confirmedBy->name }}</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">No bookings match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $bookings->links() }}
</div>
