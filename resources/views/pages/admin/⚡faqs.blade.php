<?php

use App\Models\Faq;
use Flux\Flux;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;

new #[Title('FAQs')] class extends ManagerComponent
{
    public ?int $editingId = null;

    public string $question = '';

    public string $answer = '';

    public int $sort_order = 0;

    public bool $is_published = true;

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $faq = $id ? Faq::query()->findOrFail($id) : null;
        $this->editingId = $faq?->id;
        $this->question = $faq->question ?? '';
        $this->answer = $faq->answer ?? '';
        $this->sort_order = $faq->sort_order ?? (int) Faq::query()->max('sort_order') + 1;
        $this->is_published = $faq->is_published ?? true;
        Flux::modal('faq')->show();
    }

    public function save(): void
    {
        $data = $this->validate([
            'question' => ['required', 'string', 'max:200'],
            'answer' => ['required', 'string', 'max:2000'],
            'sort_order' => ['integer', 'min:0', 'max:1000'],
            'is_published' => ['boolean'],
        ]);

        Faq::query()->updateOrCreate(['id' => $this->editingId], $data);
        Flux::modal('faq')->close();
        Flux::toast(variant: 'success', text: 'Question saved.');
    }

    public function delete(int $id): void
    {
        Faq::query()->whereKey($id)->delete();
    }

    public function with(): array
    {
        return ['faqs' => Faq::query()->orderBy('sort_order')->orderBy('id')->get()];
    }
};
?>

<div class="max-w-4xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">FAQs</flux:heading>
            <flux:text>Questions and answers shown on the home page.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="edit">New question</flux:button>
    </div>

    <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($faqs as $faq)
            <div wire:key="faq-{{ $faq->id }}" class="flex flex-wrap items-start justify-between gap-3 p-4">
                <div class="max-w-2xl">
                    <p class="font-medium">{{ $faq->question }} @unless ($faq->is_published)<flux:badge size="sm">Hidden</flux:badge>@endunless</p>
                    <flux:text class="mt-1 line-clamp-2">{{ $faq->answer }}</flux:text>
                </div>
                <div class="flex gap-2">
                    <flux:button size="sm" wire:click="edit({{ $faq->id }})">Edit</flux:button>
                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $faq->id }})" wire:confirm="Delete this question?" aria-label="Delete" />
                </div>
            </div>
        @empty
            <p class="p-6 text-sm text-zinc-500">No questions yet.</p>
        @endforelse
    </div>

    <flux:modal name="faq" class="md:w-[32rem]">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? 'Edit question' : 'New question' }}</flux:heading>
            <flux:input wire:model="question" label="Question" />
            <flux:textarea wire:model="answer" label="Answer" rows="5" />
            <flux:input wire:model="sort_order" type="number" label="Display order" />
            <flux:switch wire:model="is_published" label="Show on the website" />
            <div class="flex justify-end"><flux:button type="submit" variant="primary">Save</flux:button></div>
        </form>
    </flux:modal>
</div>
