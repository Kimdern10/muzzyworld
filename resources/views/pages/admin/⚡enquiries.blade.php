<?php

use App\Models\Enquiry;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Enquiries')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $type = '';

    public ?int $openId = null;

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function open(int $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
        Enquiry::query()->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function markUnread(int $id): void
    {
        Enquiry::query()->whereKey($id)->update(['read_at' => null]);
        $this->openId = null;
    }

    public function delete(int $id): void
    {
        Enquiry::query()->whereKey($id)->delete();
        $this->openId = null;
    }

    public function with(): array
    {
        return ['enquiries' => Enquiry::query()->when(in_array($this->type, ['contact', 'event'], true), fn ($q) => $q->where('type', $this->type))->latest()->paginate(20)];
    }
};
?>

<div class="max-w-4xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Enquiries</flux:heading>
            <flux:text>Messages from the contact and event forms. Reply by email or phone.</flux:text>
        </div>
        <flux:select wire:model.live="type" class="max-w-48">
            <flux:select.option value="">All enquiries</flux:select.option>
            <flux:select.option value="event">Event hall</flux:select.option>
            <flux:select.option value="contact">Contact form</flux:select.option>
        </flux:select>
    </div>

    <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($enquiries as $enquiry)
            <div wire:key="enq-{{ $enquiry->id }}">
                <button type="button" wire:click="open({{ $enquiry->id }})" class="flex w-full flex-wrap items-center justify-between gap-2 p-4 text-left hover:bg-zinc-50 dark:hover:bg-zinc-800/60">
                    <span class="flex items-center gap-3">
                        @if (! $enquiry->read_at)<span class="size-2 rounded-full bg-accent"></span>@endif
                        <span @class(['font-semibold' => ! $enquiry->read_at])>{{ $enquiry->name }}</span>
                        <flux:badge size="sm" :color="$enquiry->type === 'event' ? 'purple' : 'zinc'">{{ $enquiry->type === 'event' ? $enquiry->event_type : 'Contact' }}</flux:badge>
                    </span>
                    <span class="text-sm text-zinc-500">{{ $enquiry->created_at?->diffForHumans() }}</span>
                </button>
                @if ($openId === $enquiry->id)
                    <div class="space-y-3 border-t border-zinc-100 bg-zinc-50 p-4 text-sm dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex flex-wrap gap-x-6 gap-y-1 text-zinc-600 dark:text-zinc-300">
                            <a href="mailto:{{ $enquiry->email }}" class="text-accent-content">{{ $enquiry->email }}</a>
                            @if ($enquiry->phone)<a href="tel:{{ $enquiry->phone }}" class="text-accent-content">{{ $enquiry->phone }}</a>@endif
                            @if ($enquiry->subject)<span>Subject: {{ $enquiry->subject }}</span>@endif
                            @if ($enquiry->type === 'event')
                                <span>Date: {{ $enquiry->event_date?->format('D j M Y') ?? 'not decided' }}</span>
                                <span>Guests: {{ $enquiry->guests ?? '—' }}</span>
                            @endif
                        </div>
                        <p class="whitespace-pre-line">{{ $enquiry->message }}</p>
                        <div class="flex gap-2">
                            <flux:button size="sm" icon="envelope" :href="'mailto:'.$enquiry->email.'?subject='.rawurlencode('Re: your enquiry to Muzzyworld Hotel')">Reply by email</flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="markUnread({{ $enquiry->id }})">Mark unread</flux:button>
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $enquiry->id }})" wire:confirm="Delete this enquiry?" aria-label="Delete" />
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <p class="p-6 text-sm text-zinc-500">No enquiries yet.</p>
        @endforelse
    </div>

    {{ $enquiries->links() }}
</div>
