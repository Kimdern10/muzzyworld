<?php

use App\Enums\BookingStatus;
use App\Models\Room;
use App\Models\RoomPhoto;
use App\Models\RoomType;
use App\Support\ImageOptimizer;
use App\Support\Media;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;
use Livewire\WithFileUploads;

new #[Title('Edit room type')] class extends ManagerComponent
{
    use WithFileUploads;

    public RoomType $roomType;

    public string $name = '';

    public string $tagline = '';

    public string $description = '';

    public string $price = '';

    public int $max_adults = 2;

    public int $max_children = 0;

    public string $bed = '';

    public string $size_sqm = '';

    public string $amenities = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $photos = [];

    public string $newRoomNumber = '';

    public string $newRoomFloor = '';

    public function mount(RoomType $roomType): void
    {
        $this->roomType = $roomType;
        $this->fill($roomType->only('name', 'description', 'max_adults', 'max_children', 'is_active', 'sort_order'));
        $this->tagline = (string) $roomType->tagline;
        $this->bed = (string) $roomType->bed;
        $this->price = (string) $roomType->price;
        $this->size_sqm = (string) $roomType->size_sqm;
        $this->amenities = implode("\n", $roomType->amenities ?? []);
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('room_types', 'name')->ignore($this->roomType->id)],
            'tagline' => ['nullable', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'max_adults' => ['required', 'integer', 'min:1', 'max:10'],
            'max_children' => ['required', 'integer', 'min:0', 'max:10'],
            'bed' => ['nullable', 'string', 'max:80'],
            'size_sqm' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'amenities' => ['nullable', 'string', 'max:3000'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
        ]);

        $this->roomType->update([
            ...$data,
            'tagline' => $data['tagline'] ?: null,
            'bed' => $data['bed'] ?: null,
            'size_sqm' => $data['size_sqm'] !== '' ? (int) $data['size_sqm'] : null,
            'price' => (int) $data['price'],
            'amenities' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $data['amenities']) ?: []))),
        ]);

        Flux::toast(variant: 'success', text: 'Room type saved.');
    }

    public function updatedPhotos(ImageOptimizer $optimizer): void
    {
        $this->validate(['photos' => ['array', 'max:10'], 'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240']]);

        $order = (int) $this->roomType->photos()->max('sort_order');

        foreach ($this->photos as $photo) {
            $this->roomType->photos()->create(['path' => $optimizer->store($photo, 'rooms'), 'sort_order' => ++$order]);
        }

        $this->photos = [];
        Flux::toast(variant: 'success', text: 'Photos uploaded.');
    }

    public function makeCover(int $photoId): void
    {
        $photo = $this->roomType->photos()->findOrFail($photoId);
        $min = (int) $this->roomType->photos()->min('sort_order');
        $photo->update(['sort_order' => $min - 1]);
    }

    public function deletePhoto(int $photoId): void
    {
        /** @var RoomPhoto $photo */
        $photo = $this->roomType->photos()->findOrFail($photoId);
        Media::delete($photo->path);
        $photo->delete();
    }

    public function addRoom(): void
    {
        $this->validate([
            'newRoomNumber' => ['required', 'string', 'max:20', 'unique:rooms,number'],
            'newRoomFloor' => ['nullable', 'string', 'max:20'],
        ], ['newRoomNumber.unique' => 'Another room already has that number.']);

        $this->roomType->rooms()->create(['number' => trim($this->newRoomNumber), 'floor' => $this->newRoomFloor ?: null]);
        $this->reset('newRoomNumber', 'newRoomFloor');
    }

    public function toggleRoom(int $roomId): void
    {
        $room = $this->roomType->rooms()->findOrFail($roomId);
        $room->update(['is_available' => ! $room->is_available]);
    }

    public function deleteRoom(int $roomId): void
    {
        /** @var Room $room */
        $room = $this->roomType->rooms()->findOrFail($roomId);

        if ($room->bookings()->whereIn('status', BookingStatus::holding())->whereDate('check_out', '>=', today()->toDateString())->exists()) {
            Flux::toast(variant: 'danger', text: "Room {$room->number} has upcoming bookings. Move them first, or mark the room out of service.");

            return;
        }

        $room->delete();
    }

    public function deleteType(): void
    {
        if ($this->roomType->bookings()->exists()) {
            Flux::toast(variant: 'danger', text: 'This room type has bookings, so it cannot be deleted. Hide it from the website instead.');

            return;
        }

        $this->roomType->photos->each(fn (RoomPhoto $photo) => Media::delete($photo->path));
        $this->roomType->delete();
        $this->redirectRoute('admin.room-types', navigate: true);
    }

    public function with(): array
    {
        return ['gallery' => $this->roomType->photos()->get(), 'rooms' => $this->roomType->rooms()->get()];
    }
};
?>

<div class="max-w-5xl space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('admin.room-types')" wire:navigate>All room types</flux:button>
            <flux:heading size="xl" class="mt-2">{{ $roomType->name }}</flux:heading>
        </div>
        @if ($roomType->is_active)
            <flux:button size="sm" icon="eye" :href="route('rooms.show', $roomType)" target="_blank">View on website</flux:button>
        @endif
    </div>

    <form wire:submit="save" class="space-y-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input wire:model="name" label="Name" />
            <flux:input wire:model="price" type="number" label="Price per night (₦)" description="Seasonal prices can raise or lower this on set dates." />
        </div>
        <flux:input wire:model="tagline" label="Short tagline" />
        <flux:textarea wire:model="description" label="Description" rows="5" description="Leave an empty line between paragraphs." />
        <div class="grid gap-5 sm:grid-cols-4">
            <flux:input wire:model="max_adults" type="number" label="Max adults" />
            <flux:input wire:model="max_children" type="number" label="Max children" />
            <flux:input wire:model="bed" label="Bed" />
            <flux:input wire:model="size_sqm" type="number" label="Size (m²)" />
        </div>
        <flux:textarea wire:model="amenities" label="Amenities (one per line)" rows="6" />
        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input wire:model="sort_order" type="number" label="Display order" />
            <div class="pt-6"><flux:switch wire:model="is_active" label="Show on the website" /></div>
        </div>
        <div class="flex justify-end"><flux:button type="submit" variant="primary">Save changes</flux:button></div>
    </form>

    <section class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading>Photos</flux:heading>
                <flux:text>The first photo is the cover. Uploads are resized and saved as WebP so pages load fast.</flux:text>
            </div>
            <label class="cursor-pointer">
                <span class="inline-flex items-center gap-2 rounded-lg bg-accent px-4 py-2 text-sm font-medium text-accent-foreground"><flux:icon.arrow-up-tray variant="micro" /> Upload photos</span>
                <input type="file" wire:model="photos" multiple accept="image/*" class="sr-only" />
            </label>
        </div>
        <div wire:loading wire:target="photos"><flux:text>Uploading…</flux:text></div>
        @error('photos.*') <flux:text class="!text-red-600">{{ $message }}</flux:text> @enderror
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($gallery as $i => $photo)
                <div wire:key="photo-{{ $photo->id }}" class="group relative overflow-hidden rounded-lg">
                    <img src="{{ $photo->url(true) }}" alt="" class="aspect-[4/3] w-full object-cover" />
                    @if ($i === 0)<span class="absolute top-2 left-2 rounded bg-black/70 px-2 py-0.5 text-xs text-white">Cover</span>@endif
                    <div class="absolute inset-x-0 bottom-0 flex justify-end gap-1 bg-gradient-to-t from-black/70 p-2">
                        @if ($i > 0)<flux:button size="xs" wire:click="makeCover({{ $photo->id }})">Make cover</flux:button>@endif
                        <flux:button size="xs" variant="danger" icon="trash" wire:click="deletePhoto({{ $photo->id }})" wire:confirm="Delete this photo?" aria-label="Delete photo" />
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        <div>
            <flux:heading>Rooms ({{ $rooms->count() }})</flux:heading>
            <flux:text>Guests can book this type while at least one of these rooms is free. Mark a room out of service for repairs.</flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($rooms as $room)
                <div wire:key="room-{{ $room->id }}" @class(['flex items-center gap-2 rounded-lg border px-3 py-2 text-sm', 'border-zinc-200 dark:border-zinc-700' => $room->is_available, 'border-dashed border-amber-400 bg-amber-50 dark:bg-amber-950/30' => ! $room->is_available])>
                    <span class="font-medium">{{ $room->number }}</span>
                    @if ($room->floor)<span class="text-zinc-500">fl. {{ $room->floor }}</span>@endif
                    <flux:button size="xs" variant="ghost" wire:click="toggleRoom({{ $room->id }})">{{ $room->is_available ? 'Out of service' : 'Back in service' }}</flux:button>
                    <flux:button size="xs" variant="ghost" icon="x-mark" wire:click="deleteRoom({{ $room->id }})" wire:confirm="Remove room {{ $room->number }}?" aria-label="Remove room" />
                </div>
            @endforeach
        </div>
        <form wire:submit="addRoom" class="flex flex-wrap items-end gap-3">
            <flux:input wire:model="newRoomNumber" label="Room number" class="max-w-40" />
            <flux:input wire:model="newRoomFloor" label="Floor" class="max-w-28" />
            <flux:button type="submit" icon="plus">Add room</flux:button>
        </form>
    </section>

    <div class="flex justify-end">
        <flux:button variant="danger" size="sm" wire:click="deleteType" wire:confirm="Delete this room type, its photos and rooms?">Delete room type</flux:button>
    </div>
</div>
