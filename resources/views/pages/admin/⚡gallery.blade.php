<?php

use App\Models\GalleryImage;
use App\Support\ImageOptimizer;
use App\Support\Media;
use Flux\Flux;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;
use Livewire\WithFileUploads;

new #[Title('Gallery')] class extends ManagerComponent
{
    use WithFileUploads;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $uploads = [];

    public string $category = 'Hotel';

    public function upload(ImageOptimizer $optimizer): void
    {
        $this->validate([
            'uploads' => ['required', 'array', 'max:20'],
            'uploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'category' => ['required', 'in:'.implode(',', GalleryImage::CATEGORIES)],
        ]);

        $order = (int) GalleryImage::query()->max('sort_order');

        foreach ($this->uploads as $file) {
            GalleryImage::query()->create(['path' => $optimizer->store($file, 'gallery'), 'category' => $this->category, 'sort_order' => ++$order]);
        }

        $this->reset('uploads');
        Flux::toast(variant: 'success', text: 'Photos added to the gallery.');
    }

    public function updateImage(int $id, string $field, string $value): void
    {
        $image = GalleryImage::query()->findOrFail($id);

        match ($field) {
            'caption' => $image->update(['caption' => mb_substr(trim($value), 0, 150) ?: null]),
            'category' => in_array($value, GalleryImage::CATEGORIES, true) ? $image->update(['category' => $value]) : null,
            default => null,
        };
    }

    public function move(int $id, int $direction): void
    {
        $images = GalleryImage::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $images->search(fn (GalleryImage $image): bool => $image->id === $id);
        $swap = $images[$index + $direction] ?? null;

        if ($index === false || ! $swap) {
            return;
        }

        $images->each(fn (GalleryImage $image, int $i) => $image->sort_order = $i);
        [$images[$index]->sort_order, $swap->sort_order] = [$swap->sort_order, $images[$index]->sort_order];
        $images->each->save();
    }

    public function delete(int $id): void
    {
        $image = GalleryImage::query()->findOrFail($id);
        Media::delete($image->path);
        $image->delete();
    }

    public function with(): array
    {
        return ['images' => GalleryImage::query()->orderBy('sort_order')->orderBy('id')->get()];
    }
};
?>

<div class="space-y-6">
    <div>
        <flux:heading size="xl">Gallery</flux:heading>
        <flux:text>The first 8 photos also appear on the home page.</flux:text>
    </div>

    <form wire:submit="upload" class="flex flex-wrap items-end gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:input type="file" wire:model="uploads" multiple accept="image/*" label="Add photos" class="max-w-xs" />
        <flux:select wire:model="category" label="Category" class="max-w-48">
            @foreach (\App\Models\GalleryImage::CATEGORIES as $cat)
                <flux:select.option :value="$cat">{{ $cat }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:button type="submit" variant="primary" icon="arrow-up-tray">Upload</flux:button>
        @error('uploads.*') <flux:text class="w-full !text-red-600">{{ $message }}</flux:text> @enderror
    </form>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($images as $i => $image)
            <div wire:key="img-{{ $image->id }}" class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <img src="{{ $image->url(true) }}" alt="" class="aspect-[4/3] w-full object-cover" />
                <div class="space-y-2 p-3">
                    <input type="text" value="{{ $image->caption }}" placeholder="Caption" wire:change="updateImage({{ $image->id }}, 'caption', $event.target.value)" class="w-full rounded-md border border-zinc-200 bg-transparent px-2 py-1.5 text-sm dark:border-zinc-700" />
                    <div class="flex items-center gap-2">
                        <select wire:change="updateImage({{ $image->id }}, 'category', $event.target.value)" class="flex-1 rounded-md border border-zinc-200 bg-transparent px-2 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                            @foreach (\App\Models\GalleryImage::CATEGORIES as $cat)
                                <option value="{{ $cat }}" @selected($image->category === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                        <flux:button size="xs" variant="ghost" icon="chevron-left" wire:click="move({{ $image->id }}, -1)" aria-label="Move earlier" :disabled="$i === 0" />
                        <flux:button size="xs" variant="ghost" icon="chevron-right" wire:click="move({{ $image->id }}, 1)" aria-label="Move later" :disabled="$loop->last" />
                        <flux:button size="xs" variant="ghost" icon="trash" wire:click="delete({{ $image->id }})" wire:confirm="Delete this photo?" aria-label="Delete" />
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
