<?php

use App\Models\Booking;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

new class extends Component
{
    public string $reference = '';

    public string $email = '';

    public function find(): void
    {
        $this->validate([
            'reference' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:160'],
        ]);

        $key = 'manage-booking:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('reference', 'Too many attempts. Please wait a few minutes and try again.');

            return;
        }

        RateLimiter::hit($key, 600);

        $reference = strtoupper(trim($this->reference));
        $reference = str_starts_with($reference, 'MZW-') ? $reference : 'MZW-'.ltrim($reference, '-');

        $booking = Booking::query()
            ->where('reference', $reference)
            ->where('email', strtolower(trim($this->email)))
            ->first();

        if (! $booking) {
            $this->addError('reference', "We couldn't find a booking with that reference and email. Please check both and try again.");

            return;
        }

        RateLimiter::clear($key);
        $this->redirect($booking->confirmationUrl());
    }
};
?>

<form wire:submit="find" class="card space-y-5 p-6 sm:p-8">
    <label class="block">
        <span class="field-label">Booking reference</span>
        <input type="text" wire:model="reference" placeholder="MZW-ABC234" class="field uppercase" autocomplete="off" required />
        @error('reference') <span class="field-error block">{{ $message }}</span> @enderror
    </label>
    <label class="block">
        <span class="field-label">Email used for the booking</span>
        <input type="email" wire:model="email" autocomplete="email" class="field" required />
        @error('email') <span class="field-error block">{{ $message }}</span> @enderror
    </label>
    <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="find">Find my booking</span>
        <span wire:loading wire:target="find">Searching…</span>
    </button>
</form>
