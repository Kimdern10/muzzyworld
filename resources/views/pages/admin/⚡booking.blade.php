<?php

use App\Actions\UpdateBookingStatus;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Services\Availability;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Booking')] class extends Component
{
    public Booking $booking;

    public string $admin_notes = '';

    public string $room_id = '';

    public bool $notify = true;

    public function mount(Booking $booking): void
    {
        $this->booking = $booking->load('roomType', 'room', 'confirmedBy');
        $this->admin_notes = (string) $booking->admin_notes;
        $this->room_id = (string) $booking->room_id;
    }

    /**
     * Rooms of the same type that are free for this stay (plus the one already assigned).
     *
     * @return \Illuminate\Support\Collection<int, Room>
     */
    #[Computed]
    public function roomOptions()
    {
        $free = app(Availability::class)->freeRooms($this->booking->roomType, $this->booking->check_in, $this->booking->check_out, $this->booking->id);

        return $this->booking->room ? $free->push($this->booking->room)->unique('id')->sortBy('number')->values() : $free;
    }

    public function setStatus(string $status, UpdateBookingStatus $updateStatus): void
    {
        $to = BookingStatus::from($status);
        $updateStatus->handle($this->booking, $to, $this->notify, auth()->user());
        $this->booking->refresh()->load('roomType', 'room', 'confirmedBy');
        $this->room_id = (string) $this->booking->room_id;

        Flux::toast(variant: 'success', text: "Booking marked as \"{$to->label()}\".".($this->notify && in_array($to, [BookingStatus::Confirmed, BookingStatus::Cancelled], true) ? ' The guest has been emailed.' : ''));
    }

    public function saveRoom(Availability $availability): void
    {
        $room = Room::query()->where('room_type_id', $this->booking->room_type_id)->findOrFail((int) $this->room_id);

        if (! $availability->roomIsFree($room, $this->booking->check_in, $this->booking->check_out, $this->booking->id)) {
            $this->addError('room_id', "Room {$room->number} is taken for some of these nights.");

            return;
        }

        $this->booking->update(['room_id' => $room->id]);
        $this->booking->load('room');
        Flux::toast(variant: 'success', text: "Room {$room->number} assigned.");
    }

    public function saveNotes(): void
    {
        $this->validate(['admin_notes' => ['nullable', 'string', 'max:3000']]);
        $this->booking->update(['admin_notes' => $this->admin_notes ?: null]);
        Flux::toast(variant: 'success', text: 'Notes saved.');
    }
};
?>

@php
    $actions = [
        ['confirmed', 'Confirm booking', 'primary', 'check'],
        ['checked_in', 'Check in', 'primary', 'arrow-right-end-on-rectangle'],
        ['checked_out', 'Check out', 'primary', 'arrow-right-start-on-rectangle'],
        ['pending', 'Re-open booking', 'filled', 'arrow-uturn-left'],
        ['cancelled', 'Cancel booking', 'danger', 'x-mark'],
    ];
@endphp

<div class="max-w-5xl space-y-6">
    <div>
        <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('admin.bookings')" wire:navigate>All bookings</flux:button>
    </div>

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" class="font-mono">{{ $booking->reference }}</flux:heading>
            <flux:text>Requested {{ $booking->created_at?->format('j M Y, g:ia') }}</flux:text>
        </div>
        <flux:badge :color="$booking->status->color()">{{ $booking->status->label() }}</flux:badge>
    </div>

    @error('status') <flux:callout color="red" icon="exclamation-triangle" :heading="$message" /> @enderror

    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        @foreach ($actions as [$status, $label, $variant, $icon])
            @if (\App\Actions\UpdateBookingStatus::canMove($booking, BookingStatus::from($status)))
                @if ($status === 'cancelled')
                    <flux:button :variant="$variant" :icon="$icon" wire:click="setStatus('{{ $status }}')" wire:confirm="Cancel this booking? The room will be freed.">{{ $label }}</flux:button>
                @else
                    <flux:button :variant="$variant" :icon="$icon" wire:click="setStatus('{{ $status }}')">{{ $label }}</flux:button>
                @endif
            @endif
        @endforeach
        @if ($booking->status === BookingStatus::CheckedOut)
            <flux:text>This stay is complete.</flux:text>
        @endif
        <flux:spacer />
        <flux:checkbox wire:model="notify" label="Email the guest about confirmations and cancellations" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading>Stay</flux:heading>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-zinc-500">Room type</dt><dd class="font-medium">{{ $booking->roomType->name }}</dd></div>
                    <div><dt class="text-zinc-500">Guests</dt><dd class="font-medium">{{ $booking->adults }} adults, {{ $booking->children }} children</dd></div>
                    <div><dt class="text-zinc-500">Check-in</dt><dd class="font-medium">{{ $booking->check_in->format('D j M Y') }}</dd></div>
                    <div><dt class="text-zinc-500">Check-out</dt><dd class="font-medium">{{ $booking->check_out->format('D j M Y') }} ({{ $booking->nights }} {{ str('night')->plural($booking->nights) }})</dd></div>
                    <div><dt class="text-zinc-500">Total</dt><dd class="text-lg font-semibold">₦{{ number_format($booking->total) }}</dd></div>
                    <div><dt class="text-zinc-500">Arrival time</dt><dd class="font-medium">{{ $booking->arrival_time ?: '—' }}</dd></div>
                    @if ($booking->special_requests)
                        <div class="sm:col-span-2"><dt class="text-zinc-500">Special requests</dt><dd class="font-medium">{{ $booking->special_requests }}</dd></div>
                    @endif
                </dl>
            </div>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading>Room</flux:heading>
                <form wire:submit="saveRoom" class="mt-4 flex flex-wrap items-end gap-3">
                    <div class="min-w-48 flex-1">
                        <flux:select wire:model="room_id" label="Assigned room">
                            <flux:select.option value="">Choose a room</flux:select.option>
                            @foreach ($this->roomOptions as $room)
                                <flux:select.option :value="$room->id">Room {{ $room->number }} (floor {{ $room->floor }})</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:button type="submit">Save room</flux:button>
                </form>
                @error('room_id') <flux:text class="mt-2 !text-red-600">{{ $message }}</flux:text> @enderror
                <flux:text class="mt-2 text-xs">Only rooms that are free for every night of this stay are listed.</flux:text>
            </div>

            <form wire:submit="saveNotes" class="space-y-3 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:textarea wire:model="admin_notes" label="Staff notes (guests never see these)" rows="3" />
                <flux:button type="submit" size="sm">Save notes</flux:button>
            </form>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading>Guest</flux:heading>
                <p class="mt-3 font-medium">{{ $booking->guest_name }}</p>
                <div class="mt-3 space-y-2 text-sm">
                    <a href="tel:{{ $booking->phone }}" class="flex items-center gap-2 text-accent-content"><flux:icon.phone variant="micro" /> {{ $booking->phone }}</a>
                    <a href="https://wa.me/{{ preg_replace('/^0/', '234', preg_replace('/\D/', '', $booking->phone)) }}" target="_blank" class="flex items-center gap-2 text-accent-content"><flux:icon.chat-bubble-left variant="micro" /> WhatsApp</a>
                    <a href="mailto:{{ $booking->email }}" class="flex items-center gap-2 break-all text-accent-content"><flux:icon.envelope variant="micro" /> {{ $booking->email }}</a>
                </div>
            </div>
            <div class="rounded-xl border border-zinc-200 p-5 text-sm dark:border-zinc-700">
                <flux:heading>History</flux:heading>
                <ul class="mt-3 space-y-2 text-zinc-600 dark:text-zinc-300">
                    <li>Requested: {{ $booking->created_at?->format('j M, g:ia') }}</li>
                    @foreach (['confirmed_at' => 'Confirmed', 'checked_in_at' => 'Checked in', 'checked_out_at' => 'Checked out', 'cancelled_at' => 'Cancelled'] as $field => $label)
                        @if ($booking->{$field})
                            <li>{{ $label }}: {{ $booking->{$field}->format('j M, g:ia') }}@if ($field === 'confirmed_at' && $booking->confirmedBy) <span class="font-medium">by {{ $booking->confirmedBy->name }}</span>@endif</li>
                        @endif
                    @endforeach
                </ul>
                <div class="mt-4 flex flex-col gap-2">
                    <flux:button size="sm" icon="document-arrow-down" :href="$booking->pdfUrl()">Download PDF</flux:button>
                    <flux:button size="sm" variant="ghost" icon="eye" :href="$booking->confirmationUrl()" target="_blank">Guest's view</flux:button>
                </div>
            </div>
        </div>
    </div>
</div>
