@props([
    'title',
    'description',
])

<div class="flex w-full flex-col">
    <h1 class="font-display text-4xl font-semibold text-zinc-950 dark:text-white">{{ $title }}</h1>
    <flux:subheading class="mt-2">{{ $description }}</flux:subheading>
</div>
