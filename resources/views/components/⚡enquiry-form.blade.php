<?php

use App\Mail\NewEnquiry;
use App\Models\Enquiry;
use App\Models\Setting;
use App\Support\Mailer;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    /** "contact" or "event" */
    #[Locked]
    public string $type = 'contact';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $subject = '';

    public string $message = '';

    public string $event_type = '';

    public string $event_date = '';

    public string $guests = '';

    /** Honeypot: real people never see or fill this field. */
    public string $website = '';

    public bool $sent = false;

    public function mount(string $type = 'contact'): void
    {
        $this->type = $type === 'event' ? 'event' : 'contact';
    }

    public function send(): void
    {
        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => [$this->type === 'event' ? 'required' : 'nullable', 'string', 'regex:/^[0-9+()\s-]{7,20}$/'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ];

        if ($this->type === 'event') {
            $rules += [
                'event_type' => ['required', 'in:'.implode(',', Enquiry::EVENT_TYPES)],
                'event_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
                'guests' => ['nullable', 'integer', 'min:1', 'max:2000'],
            ];
        } else {
            $rules['subject'] = ['nullable', 'string', 'max:150'];
        }

        $data = $this->validate($rules, ['phone.regex' => 'Please enter a valid phone number.']);

        if ($this->website !== '') {
            $this->sent = true;

            return;
        }

        $key = 'enquiry:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('message', 'You have sent several messages already. Please wait a few minutes or call us.');

            return;
        }

        RateLimiter::hit($key, 600);

        $enquiry = Enquiry::query()->create([
            'type' => $this->type,
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?: null,
            'subject' => $data['subject'] ?? null ?: null,
            'message' => trim($data['message']),
            'event_type' => $data['event_type'] ?? null,
            'event_date' => ($data['event_date'] ?? '') ?: null,
            'guests' => ($data['guests'] ?? '') !== '' ? (int) $data['guests'] : null,
            'ip_address' => request()->ip(),
        ]);

        Mailer::send(Setting::get('notification_email'), new NewEnquiry($enquiry));

        $this->reset('name', 'email', 'phone', 'subject', 'message', 'event_type', 'event_date', 'guests');
        $this->sent = true;
    }
};
?>

<div class="card p-6 sm:p-8">
    @if ($sent)
        <div class="py-10 text-center" wire:transition>
            <span class="mx-auto grid size-16 place-items-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-900/40 dark:text-emerald-400"><x-icon name="check" class="size-8" /></span>
            <h3 class="mt-6 font-display text-3xl font-semibold">Thank you!</h3>
            <p class="mt-3 text-silver-600 dark:text-silver-400">{{ $type === 'event' ? 'Our events team will contact you within one working day with availability and a quote.' : "We've received your message and will reply shortly." }}</p>
            <button type="button" wire:click="$set('sent', false)" class="btn-ghost mt-8">Send another message</button>
        </div>
    @else
        <form wire:submit="send" class="grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="field-label">Your name</span>
                <input type="text" wire:model="name" autocomplete="name" class="field" required />
                @error('name') <span class="field-error block">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="field-label">Email</span>
                <input type="email" wire:model="email" autocomplete="email" class="field" required />
                @error('email') <span class="field-error block">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="field-label">Phone{{ $type === 'event' ? '' : ' (optional)' }}</span>
                <input type="tel" wire:model="phone" autocomplete="tel" class="field" @required($type === 'event') />
                @error('phone') <span class="field-error block">{{ $message }}</span> @enderror
            </label>

            @if ($type === 'event')
                <label class="block">
                    <span class="field-label">Type of event</span>
                    <select wire:model="event_type" class="field" required>
                        <option value="">Choose…</option>
                        @foreach (\App\Models\Enquiry::EVENT_TYPES as $eventType)
                            <option value="{{ $eventType }}">{{ $eventType }}</option>
                        @endforeach
                    </select>
                    @error('event_type') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="field-label">Event date (optional)</span>
                    <input type="date" wire:model="event_date" min="{{ today()->toDateString() }}" class="field" />
                    @error('event_date') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
                <label class="block">
                    <span class="field-label">Number of guests</span>
                    <input type="number" wire:model="guests" min="1" max="2000" class="field" placeholder="e.g. 250" />
                    @error('guests') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
            @else
                <label class="block">
                    <span class="field-label">Subject (optional)</span>
                    <input type="text" wire:model="subject" class="field" />
                    @error('subject') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
            @endif

            <label class="block sm:col-span-2">
                <span class="field-label">{{ $type === 'event' ? 'Tell us about your event' : 'Message' }}</span>
                <textarea wire:model="message" rows="5" class="field" required placeholder="{{ $type === 'event' ? 'Layout, catering, rooms for guests, budget…' : 'How can we help?' }}"></textarea>
                @error('message') <span class="field-error block">{{ $message }}</span> @enderror
            </label>

            <div class="hidden" aria-hidden="true">
                <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off" /></label>
            </div>

            <div class="flex flex-col gap-4 sm:col-span-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-silver-500">We only use your details to reply. See our <a href="{{ route('privacy') }}" class="underline">privacy policy</a>.</p>
                <button type="submit" class="btn-primary shrink-0" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="send">{{ $type === 'event' ? 'Request a quote' : 'Send message' }}</span>
                    <span wire:loading wire:target="send">Sending…</span>
                </button>
            </div>
        </form>
    @endif
</div>
