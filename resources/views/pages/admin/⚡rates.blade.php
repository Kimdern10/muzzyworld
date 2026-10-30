<?php

use App\Models\RoomType;
use App\Models\SeasonalRate;
use Flux\Flux;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;

new #[Title('Seasonal prices')] class extends ManagerComponent
{
    public ?int $editingId = null;

    public string $name = '';

    public string $room_type_id = '';

    public string $starts_on = '';

    public string $ends_on = '';

    public string $percent = '';

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $rate = $id ? SeasonalRate::query()->findOrFail($id) : null;
        $this->editingId = $rate?->id;
        $this->name = $rate->name ?? '';
        $this->room_type_id = (string) ($rate?->room_type_id);
        $this->starts_on = $rate?->starts_on->toDateString() ?? '';
        $this->ends_on = $rate?->ends_on->toDateString() ?? '';
        $this->percent = $rate ? (string) $rate->percent : '';
        Flux::modal('rate')->show();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'room_type_id' => ['nullable', 'exists:room_types,id'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'percent' => ['required', 'integer', 'min:-90', 'max:500', 'not_in:0'],
        ], ['percent.not_in' => 'Enter how much to raise (e.g. 20) or lower (e.g. -15) the price.']);

        SeasonalRate::query()->updateOrCreate(['id' => $this->editingId], [...$data, 'room_type_id' => $data['room_type_id'] ?: null, 'percent' => (int) $data['percent']]);

        Flux::modal('rate')->close();
        Flux::toast(variant: 'success', text: 'Seasonal price saved.');
    }

    public function delete(int $id): void
    {
        SeasonalRate::query()->whereKey($id)->delete();
    }

    public function with(): array
    {
        return [
            'rates' => SeasonalRate::query()->with('roomType')->orderByDesc('starts_on')->get(),
            'roomTypes' => RoomType::query()->orderBy('sort_order')->get(),
        ];
    }
};
?>

<div class="max-w-4xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Seasonal prices</flux:heading>
            <flux:text>Raise prices for busy periods (Christmas, convocation, festivals) or offer discounts. Nights in the season use the adjusted price; existing bookings keep their price.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="edit">New season</flux:button>
    </div>

    <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($rates as $rate)
            <div wire:key="rate-{{ $rate->id }}" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div>
                    <p class="font-medium">{{ $rate->name }} <flux:badge size="sm" :color="$rate->percent > 0 ? 'red' : 'green'">{{ $rate->percent > 0 ? '+' : '' }}{{ $rate->percent }}%</flux:badge></p>
                    <flux:text>{{ $rate->starts_on->format('j M Y') }} – {{ $rate->ends_on->format('j M Y') }} · {{ $rate->roomType->name ?? 'All room types' }}@if ($rate->ends_on->lt(today())) · <span class="text-zinc-400">ended</span>@endif</flux:text>
                </div>
                <div class="flex gap-2">
                    <flux:button size="sm" wire:click="edit({{ $rate->id }})">Edit</flux:button>
                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $rate->id }})" wire:confirm="Delete this season?" aria-label="Delete" />
                </div>
            </div>
        @empty
            <p class="p-6 text-sm text-zinc-500">No seasonal prices yet.</p>
        @endforelse
    </div>

    <flux:modal name="rate" class="md:w-[28rem]">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? 'Edit season' : 'New season' }}</flux:heading>
            <flux:input wire:model="name" label="Name" placeholder="e.g. Christmas & New Year" />
            <flux:select wire:model="room_type_id" label="Applies to">
                <flux:select.option value="">All room types</flux:select.option>
                @foreach ($roomTypes as $type)
                    <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="starts_on" type="date" label="First night" />
                <flux:input wire:model="ends_on" type="date" label="Last night" />
            </div>
            <flux:input wire:model="percent" type="number" label="Price change (%)" description="20 = 20% more expensive, -15 = 15% cheaper." />
            <div class="flex justify-end"><flux:button type="submit" variant="primary">Save</flux:button></div>
        </form>
    </flux:modal>
</div>
