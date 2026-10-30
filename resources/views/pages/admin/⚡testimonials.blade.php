<?php

use App\Models\Testimonial;
use Flux\Flux;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;

new #[Title('Testimonials')] class extends ManagerComponent
{
    public ?int $editingId = null;

    public string $name = '';

    public string $location = '';

    public string $quote = '';

    public int $rating = 5;

    public int $sort_order = 0;

    public bool $is_published = true;

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $item = $id ? Testimonial::query()->findOrFail($id) : null;
        $this->editingId = $item?->id;
        $this->name = $item->name ?? '';
        $this->location = (string) $item?->location;
        $this->quote = $item->quote ?? '';
        $this->rating = $item->rating ?? 5;
        $this->sort_order = $item->sort_order ?? 0;
        $this->is_published = $item->is_published ?? true;
        Flux::modal('testimonial')->show();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:80'],
            'quote' => ['required', 'string', 'max:600'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
            'is_published' => ['boolean'],
        ]);

        Testimonial::query()->updateOrCreate(['id' => $this->editingId], [...$data, 'location' => $data['location'] ?: null]);
        Flux::modal('testimonial')->close();
        Flux::toast(variant: 'success', text: 'Testimonial saved.');
    }

    public function delete(int $id): void
    {
        Testimonial::query()->whereKey($id)->delete();
    }

    public function with(): array
    {
        return ['items' => Testimonial::query()->orderBy('sort_order')->orderByDesc('id')->get()];
    }
};
?>

<div class="max-w-4xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Testimonials</flux:heading>
            <flux:text>Guest reviews shown in the home page slider.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="edit">New testimonial</flux:button>
    </div>

    <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($items as $item)
            <div wire:key="t-{{ $item->id }}" class="flex flex-wrap items-start justify-between gap-3 p-4">
                <div class="max-w-2xl">
                    <p class="font-medium">{{ $item->name }} <span class="text-sm text-zinc-500">{{ $item->location }}</span> @unless ($item->is_published)<flux:badge size="sm">Hidden</flux:badge>@endunless</p>
                    <flux:text class="mt-1">“{{ $item->quote }}” · {{ str_repeat('★', $item->rating) }}</flux:text>
                </div>
                <div class="flex gap-2">
                    <flux:button size="sm" wire:click="edit({{ $item->id }})">Edit</flux:button>
                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $item->id }})" wire:confirm="Delete this testimonial?" aria-label="Delete" />
                </div>
            </div>
        @empty
            <p class="p-6 text-sm text-zinc-500">No testimonials yet.</p>
        @endforelse
    </div>

    <flux:modal name="testimonial" class="md:w-[30rem]">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? 'Edit testimonial' : 'New testimonial' }}</flux:heading>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="name" label="Guest name" />
                <flux:input wire:model="location" label="From (city)" />
            </div>
            <flux:textarea wire:model="quote" label="What they said" rows="4" />
            <div class="grid grid-cols-2 gap-4">
                <flux:select wire:model="rating" label="Stars">
                    @foreach ([5, 4, 3, 2, 1] as $stars)
                        <flux:select.option :value="$stars">{{ $stars }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="sort_order" type="number" label="Display order" />
            </div>
            <flux:switch wire:model="is_published" label="Show on the website" />
            <div class="flex justify-end"><flux:button type="submit" variant="primary">Save</flux:button></div>
        </form>
    </flux:modal>
</div>
