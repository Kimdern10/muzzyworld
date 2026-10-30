<?php

use App\Actions\CreateBooking;
use App\Models\RoomType;
use App\Services\Availability;
use App\Services\RoomPricing;
use App\Support\Stay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public int $roomTypeId;

    public string $check_in = '';

    public string $check_out = '';

    public int $adults = 2;

    public int $children = 0;

    public int $step = 1;

    public string $guest_name = '';

    public string $email = '';

    public string $phone = '';

    public string $arrival_time = '';

    public string $special_requests = '';

    public bool $agree = false;

    /** Honeypot: real people never see or fill this field. */
    public string $website = '';

    /**
     * @param  array{check_in: string, check_out: string, adults: int, children: int}|null  $stay
     */
    public function mount(RoomType $roomType, ?array $stay = null): void
    {
        $this->roomTypeId = $roomType->id;
        $this->check_in = $stay['check_in'] ?? today()->toDateString();
        $this->check_out = $stay['check_out'] ?? today()->addDay()->toDateString();
        $this->adults = min($stay['adults'] ?? 2, $roomType->max_adults);
        $this->children = min($stay['children'] ?? 0, $roomType->max_children);
    }

    #[Computed]
    public function roomType(): RoomType
    {
        return RoomType::query()->findOrFail($this->roomTypeId);
    }

    #[Computed]
    public function stay(): ?Stay
    {
        return Stay::make($this->check_in, $this->check_out, $this->adults, $this->children);
    }

    #[Computed]
    public function freeRooms(): int
    {
        return $this->stay ? app(Availability::class)->freeCount($this->roomType, $this->stay->checkIn, $this->stay->checkOut) : 0;
    }

    /**
     * @return array{nights: int, total: int, nightly: list<array{date: CarbonImmutable, price: int, season: string|null}>}|null
     */
    #[Computed]
    public function quote(): ?array
    {
        return $this->stay ? app(RoomPricing::class)->quote($this->roomType, $this->stay->checkIn, $this->stay->checkOut) : null;
    }

    /**
     * Keep check-out after check-in when the guest moves check-in forward.
     */
    public function updatedCheckIn(): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->check_in) && $this->check_out <= $this->check_in) {
            $this->check_out = CarbonImmutable::parse($this->check_in)->addDay()->toDateString();
        }
    }

    public function continue(): void
    {
        $this->validateStay();
        $this->step = 2;
    }

    public function back(): void
    {
        $this->step = 1;
    }

    public function book(CreateBooking $createBooking): void
    {
        $this->validateStay();

        $data = $this->validate([
            'guest_name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^[0-9+()\s-]{7,20}$/'],
            'arrival_time' => ['nullable', 'string', 'max:40'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'agree' => ['accepted'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'agree.accepted' => 'Please agree to the booking terms.',
        ]);

        // Bots fill in the hidden field: pretend all is well and save nothing.
        if ($this->website !== '') {
            $this->redirectRoute('home');

            return;
        }

        $key = 'booking:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('guest_name', 'Too many booking attempts. Please try again in a few minutes or call us.');

            return;
        }

        RateLimiter::hit($key, 600);

        $booking = $createBooking->handle($this->roomType, [
            'check_in' => $this->check_in,
            'check_out' => $this->check_out,
            'adults' => $this->adults,
            'children' => $this->children,
            'guest_name' => trim($data['guest_name']),
            'email' => trim($data['email']),
            'phone' => trim($data['phone']),
            'arrival_time' => $data['arrival_time'] ?: null,
            'special_requests' => $data['special_requests'] ?: null,
            'ip_address' => request()->ip(),
        ]);

        $this->redirect($booking->confirmationUrl());
    }

    private function validateStay(): void
    {
        $this->validate([
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:'.$this->roomType->max_adults],
            'children' => ['required', 'integer', 'min:0', 'max:'.$this->roomType->max_children],
        ], [
            'check_in.after_or_equal' => 'Check-in cannot be in the past.',
            'check_out.after' => 'Check-out must be after check-in.',
            'adults.max' => 'This room sleeps up to :max adults.',
            'children.max' => $this->roomType->max_children ? 'This room allows up to :max children.' : 'This room is for adults only.',
        ]);

        if (! $this->stay) {
            $this->step = 1;

            throw ValidationException::withMessages(['check_out' => 'Stays can be up to '.Stay::MAX_NIGHTS.' nights. Please call us for longer stays.']);
        }

        if ($this->freeRooms === 0) {
            $this->step = 1;

            throw ValidationException::withMessages(['check_in' => 'Sorry, this room is fully booked for those dates. Please try other dates.']);
        }
    }
};
?>

<div class="card overflow-hidden">
    <div class="bg-silver-950 px-6 py-6 text-white">
        <p class="text-xs tracking-[0.25em] text-silver-400 uppercase">From</p>
        <p class="font-display text-4xl font-semibold">₦{{ number_format($this->roomType->price) }}<span class="font-sans text-sm font-normal text-silver-400"> / night</span></p>
        <div class="mt-4 flex gap-2 text-xs">
            <span @class(['rounded-full px-3 py-1', 'bg-crimson-600' => $step === 1, 'bg-white/10 text-silver-400' => $step !== 1])>1. Your stay</span>
            <span @class(['rounded-full px-3 py-1', 'bg-crimson-600' => $step === 2, 'bg-white/10 text-silver-400' => $step !== 2])>2. Your details</span>
        </div>
    </div>

    <div class="p-6">
        @if ($step === 1)
            <form wire:submit="continue" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <label class="block">
                        <span class="field-label">Check-in</span>
                        <input type="date" wire:model.live="check_in" min="{{ today()->toDateString() }}" class="field" required />
                    </label>
                    <label class="block">
                        <span class="field-label">Check-out</span>
                        <input type="date" wire:model.live="check_out" min="{{ $check_in ?: today()->toDateString() }}" class="field" required />
                    </label>
                </div>
                @error('check_in') <p class="field-error">{{ $message }}</p> @enderror
                @error('check_out') <p class="field-error">{{ $message }}</p> @enderror

                <div class="grid grid-cols-2 gap-3">
                    <label class="block">
                        <span class="field-label">Adults</span>
                        <select wire:model.live="adults" class="field">
                            @foreach (range(1, $this->roomType->max_adults) as $n)
                                <option value="{{ $n }}">{{ $n }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="field-label">Children</span>
                        <select wire:model.live="children" class="field" @disabled($this->roomType->max_children === 0)>
                            @foreach (range(0, $this->roomType->max_children) as $n)
                                <option value="{{ $n }}">{{ $n }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                @error('adults') <p class="field-error">{{ $message }}</p> @enderror
                @error('children') <p class="field-error">{{ $message }}</p> @enderror

                <div wire:loading.class="opacity-50" class="transition">
                    @if ($this->quote)
                        <div class="rounded-2xl bg-silver-100 p-4 text-sm dark:bg-silver-950">
                            @if ($this->freeRooms > 0)
                                <p class="flex items-center gap-2 font-medium text-emerald-700 dark:text-emerald-400">
                                    <span class="size-2 rounded-full bg-emerald-500"></span>
                                    {{ $this->freeRooms <= 2 ? 'Only '.$this->freeRooms.' left for these dates' : 'Available for your dates' }}
                                </p>
                            @else
                                <p class="flex items-center gap-2 font-medium text-crimson-600 dark:text-crimson-400"><span class="size-2 rounded-full bg-crimson-500"></span> Fully booked for these dates</p>
                            @endif

                            @php($seasons = collect($this->quote['nightly'])->whereNotNull('season')->groupBy('season'))
                            <dl class="mt-3 space-y-1.5 text-silver-600 dark:text-silver-300">
                                @php($standardNights = collect($this->quote['nightly'])->whereNull('season'))
                                @if ($standardNights->isNotEmpty())
                                    <div class="flex justify-between"><dt>₦{{ number_format($this->roomType->price) }} × {{ $standardNights->count() }} {{ str('night')->plural($standardNights->count()) }}</dt><dd>₦{{ number_format($standardNights->sum('price')) }}</dd></div>
                                @endif
                                @foreach ($seasons as $season => $nights)
                                    <div class="flex justify-between"><dt>{{ $season }}: {{ $nights->count() }} {{ str('night')->plural($nights->count()) }}</dt><dd>₦{{ number_format($nights->sum('price')) }}</dd></div>
                                @endforeach
                                <div class="flex justify-between border-t border-silver-200 pt-2 text-base font-semibold text-silver-950 dark:border-silver-800 dark:text-white"><dt>Total</dt><dd>₦{{ number_format($this->quote['total']) }}</dd></div>
                            </dl>
                        </div>
                    @endif
                </div>

                <button type="submit" class="btn-primary w-full" @disabled($this->quote && $this->freeRooms === 0)>
                    Continue <x-icon name="arrow-right" class="size-4" />
                </button>
                <p class="text-center text-xs text-silver-500">No payment now. You pay at the hotel.</p>
            </form>
        @else
            <form wire:submit="book" class="space-y-4">
                <div class="flex items-start justify-between gap-4 rounded-2xl bg-silver-100 p-4 text-sm dark:bg-silver-950">
                    <div>
                        <p class="font-medium text-silver-950 dark:text-white">{{ $this->stay?->checkIn->format('D j M') }} – {{ $this->stay?->checkOut->format('D j M Y') }}</p>
                        <p class="text-silver-500">{{ $this->quote['nights'] ?? 0 }} {{ str('night')->plural($this->quote['nights'] ?? 0) }} · {{ $adults + $children }} {{ str('guest')->plural($adults + $children) }} · ₦{{ number_format($this->quote['total'] ?? 0) }}</p>
                    </div>
                    <button type="button" wire:click="back" class="text-xs font-medium text-crimson-600 underline dark:text-crimson-400">Change</button>
                </div>

                <label class="block">
                    <span class="field-label">Full name</span>
                    <input type="text" wire:model="guest_name" autocomplete="name" class="field" required />
                    @error('guest_name') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="field-label">Email</span>
                    <input type="email" wire:model="email" autocomplete="email" class="field" required />
                    @error('email') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="field-label">Phone / WhatsApp</span>
                    <input type="tel" wire:model="phone" autocomplete="tel" placeholder="0803 000 0000" class="field" required />
                    @error('phone') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="field-label">Arrival time (optional)</span>
                    <input type="text" wire:model="arrival_time" placeholder="e.g. 4pm" class="field" />
                </label>
                <label class="block">
                    <span class="field-label">Special requests (optional)</span>
                    <textarea wire:model="special_requests" rows="3" class="field" placeholder="Airport pickup, extra pillows, a quiet room…"></textarea>
                    @error('special_requests') <span class="field-error block">{{ $message }}</span> @enderror
                </label>

                <div class="hidden" aria-hidden="true">
                    <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off" /></label>
                </div>

                <label class="flex items-start gap-3 text-sm text-silver-600 dark:text-silver-300">
                    <input type="checkbox" wire:model="agree" class="mt-1 size-4 rounded accent-crimson-600" />
                    <span>I understand this is a booking request, confirmed by the hotel by email, and I agree to the <a href="{{ route('privacy') }}" target="_blank" class="text-crimson-600 underline dark:text-crimson-400">privacy policy</a>.</span>
                </label>
                @error('agree') <p class="field-error">{{ $message }}</p> @enderror
                @error('check_in') <p class="field-error">{{ $message }}</p> @enderror

                <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="book">Request booking</span>
                    <span wire:loading wire:target="book">Sending…</span>
                </button>
            </form>
        @endif
    </div>
</div>
