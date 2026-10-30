@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Muzzy World admin" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center">
            <img src="/favicon.svg" alt="" class="size-8" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Muzzy World" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center">
            <img src="/favicon.svg" alt="" class="size-8" />
        </x-slot>
    </flux:brand>
@endif
