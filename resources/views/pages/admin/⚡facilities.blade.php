<?php

use App\Models\Facility;
use App\Support\ImageOptimizer;
use App\Support\Media;
use Flux\Flux;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;
use Livewire\WithFileUploads;

new #[Title('Facilities')] class extends ManagerComponent
{
    use WithFileUploads;

    public ?int $editingId = null;

    public string $name = '';

    public string $icon = 'sparkles';

    public string $summary = '';

    public string $description = '';

    public string $hours = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $image = null;

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $this->reset('image');
        $facility = $id ? Facility::query()->findOrFail($id) : null;
        $this->editingId = $facility?->id;
        $this->name = $facility->name ?? '';
        $this->icon = $facility->icon ?? 'sparkles';
        $this->summary = $facility->summary ?? '';
        $this->description = (string) $facility?->description;
        $this->hours = (string) $facility?->hours;
        $this->sort_order = $facility->sort_order ?? (int) Facility::query()->max('sort_order') + 1;
        $this->is_active = $facility->is_active ?? true;
        Flux::modal('facility')->show();
    }

    public function save(ImageOptimizer $optimizer): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['required', 'in:'.implode(',', array_keys(Facility::ICONS))],
            'summary' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'hours' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
            'is_active' => ['boolean'],
            'image' => [$this->editingId ? 'nullable' : 'required', 'image', 'max:10240'],
        ]);

        $facility = $this->editingId ? Facility::query()->findOrFail($this->editingId) : new Facility(['slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4))]);
        unset($data['image']);
        $facility->fill([...$data, 'description' => $data['description'] ?: null, 'hours' => $data['hours'] ?: null]);

        if ($this->image) {
            Media::delete($facility->image_path);
            $facility->image_path = $optimizer->store($this->image, 'facilities');
        }

        $facility->save();
        Flux::modal('facility')->close();
        Flux::toast(variant: 'success', text: 'Facility saved.');
    }

    public function delete(int $id): void
    {
        $facility = Facility::query()->findOrFail($id);
        Media::delete($facility->image_path);
        $facility->delete();
    }

    public function with(): array
    {
        return ['facilities' => Facility::query()->orderBy('sort_order')->get()];
    }
};
?>

<div class="max-w-5xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Facilities</flux:heading>
            <flux:text>Restaurant, bar & nightclub, gym, spa, event hall and anything else shown on the website.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="edit">New facility</flux:button>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($facilities as $facility)
            <div wire:key="facility-{{ $facility->id }}" class="flex gap-4 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <img src="{{ $facility->imageUrl(true) }}" alt="" class="size-24 shrink-0 rounded-lg object-cover" />
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2"><flux:heading>{{ $facility->name }}</flux:heading> @unless ($facility->is_active)<flux:badge size="sm">Hidden</flux:badge>@endunless</div>
                    <flux:text class="line-clamp-2">{{ $facility->summary }}</flux:text>
                    <div class="mt-2 flex gap-2">
                        <flux:button size="xs" wire:click="edit({{ $facility->id }})">Edit</flux:button>
                        <flux:button size="xs" variant="ghost" icon="trash" wire:click="delete({{ $facility->id }})" wire:confirm="Delete {{ $facility->name }}?" aria-label="Delete" />
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <flux:modal name="facility" class="md:w-[32rem]">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? 'Edit facility' : 'New facility' }}</flux:heading>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="name" label="Name" />
                <flux:select wire:model="icon" label="Icon">
                    @foreach (\App\Models\Facility::ICONS as $value => $label)
                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:input wire:model="summary" label="Short summary" />
            <flux:textarea wire:model="description" label="More details" rows="3" />
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="hours" label="Opening hours" placeholder="7:00am – 10:00pm" />
                <flux:input wire:model="sort_order" type="number" label="Display order" />
            </div>
            <flux:input type="file" wire:model="image" label="Photo" accept="image/*" />
            <flux:switch wire:model="is_active" label="Show on the website" />
            <div class="flex justify-end"><flux:button type="submit" variant="primary">Save</flux:button></div>
        </form>
    </flux:modal>
</div>
