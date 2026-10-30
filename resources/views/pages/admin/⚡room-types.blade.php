<?php

use App\Models\RoomType;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;

new #[Title('Rooms & room types')] class extends ManagerComponent
{
    public string $name = '';

    public string $price = '';

    public function create(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80', 'unique:room_types,name'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        $roomType = RoomType::query()->create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => 'Describe this room here.',
            'price' => (int) $data['price'],
            'is_active' => false,
            'sort_order' => (int) RoomType::query()->max('sort_order') + 1,
        ]);

        $this->redirectRoute('admin.room-types.edit', $roomType, navigate: true);
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'room';
        $candidate = $slug;

        for ($i = 2; RoomType::query()->where('slug', $candidate)->exists(); $i++) {
            $candidate = "{$slug}-{$i}";
        }

        return $candidate;
    }

    public function with(): array
    {
        return ['roomTypes' => RoomType::query()->withCount('rooms')->with('photos')->orderBy('sort_order')->orderBy('price')->get()];
    }
};
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Rooms & room types</flux:heading>
            <flux:text>A room type (e.g. Deluxe Room) is what guests book. Each has numbered rooms so nothing is double-booked.</flux:text>
        </div>
        <flux:modal.trigger name="new-room-type">
            <flux:button variant="primary" icon="plus">New room type</flux:button>
        </flux:modal.trigger>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roomTypes as $roomType)
            <a href="{{ route('admin.room-types.edit', $roomType) }}" wire:navigate wire:key="type-{{ $roomType->id }}" class="overflow-hidden rounded-xl border border-zinc-200 transition hover:border-accent dark:border-zinc-700">
                @if ($roomType->coverUrl(true))
                    <img src="{{ $roomType->coverUrl(true) }}" alt="" class="aspect-[16/9] w-full object-cover" />
                @else
                    <div class="grid aspect-[16/9] place-items-center bg-zinc-100 text-zinc-400 dark:bg-zinc-800"><flux:icon.photo /></div>
                @endif
                <div class="p-4">
                    <div class="flex items-center justify-between gap-2">
                        <flux:heading>{{ $roomType->name }}</flux:heading>
                        @unless ($roomType->is_active)<flux:badge size="sm" color="zinc">Hidden</flux:badge>@endunless
                    </div>
                    <flux:text class="mt-1">₦{{ number_format($roomType->price) }} / night · {{ $roomType->rooms_count }} {{ str('room')->plural($roomType->rooms_count) }} · {{ $roomType->photos->count() }} photos</flux:text>
                </div>
            </a>
        @endforeach
    </div>

    <flux:modal name="new-room-type" class="md:w-96">
        <form wire:submit="create" class="space-y-5">
            <flux:heading size="lg">New room type</flux:heading>
            <flux:input wire:model="name" label="Name" placeholder="e.g. Family Suite" />
            <flux:input wire:model="price" type="number" label="Price per night (₦)" />
            <flux:text class="text-xs">It stays hidden from the website until you add photos and rooms and switch it on.</flux:text>
            <div class="flex justify-end"><flux:button type="submit" variant="primary">Create</flux:button></div>
        </form>
    </flux:modal>
</div>
