@props(['room', 'stay' => null, 'delay' => 0])

{{-- $stay (optional): ['free' => int, 'total' => int, 'nights' => int, 'query' => array] for chosen dates. --}}
@php($url = route('rooms.show', array_merge(['roomType' => $room], $stay['query'] ?? [])))

<article class="card group zoom-img flex flex-col overflow-hidden" data-reveal style="--delay: {{ $delay }}ms">
    <a href="{{ $url }}" wire:navigate.hover class="relative block aspect-[4/3] overflow-hidden">
        <img src="{{ $room->coverUrl(true) }}" alt="{{ $room->name }}" loading="lazy" class="size-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
        <span class="absolute top-4 left-4 rounded-full bg-white/90 px-3 py-1 text-[0.65rem] font-medium tracking-[0.2em] text-silver-900 uppercase backdrop-blur">{{ $room->size_sqm }} m²</span>
        @if ($stay)
            <span @class([
                'absolute top-4 right-4 rounded-full px-3 py-1 text-[0.65rem] font-medium tracking-[0.15em] uppercase',
                'bg-emerald-500 text-white' => $stay['free'] > 2,
                'bg-amber-400 text-silver-950' => $stay['free'] > 0 && $stay['free'] <= 2,
                'bg-silver-900 text-silver-300' => $stay['free'] === 0,
            ])>{{ $stay['free'] === 0 ? 'Fully booked' : ($stay['free'] <= 2 ? 'Only '.$stay['free'].' left' : 'Available') }}</span>
        @endif
        <p class="absolute bottom-4 left-5 text-white">
            <span class="text-xs tracking-widest text-silver-300 uppercase">From</span>
            <span class="block font-display text-3xl font-semibold">₦{{ number_format($room->price) }}<span class="font-sans text-sm font-normal text-silver-300"> / night</span></span>
        </p>
    </a>
    <div class="flex flex-1 flex-col p-6">
        <h3 class="font-display text-2xl font-semibold text-silver-950 dark:text-white">
            <a href="{{ $url }}" wire:navigate.hover class="transition group-hover:text-crimson-600 dark:group-hover:text-crimson-400">{{ $room->name }}</a>
        </h3>
        <p class="mt-2 text-sm leading-relaxed text-silver-600 dark:text-silver-400">{{ $room->tagline }}</p>
        <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-xs text-silver-500 dark:text-silver-400">
            <span class="inline-flex items-center gap-1.5"><x-icon name="users" class="size-4 text-crimson-500" /> Up to {{ $room->capacity() }} guests</span>
            <span class="inline-flex items-center gap-1.5"><x-icon name="bed" class="size-4 text-crimson-500" /> {{ $room->bed }}</span>
        </div>
        <div class="mt-auto flex items-center justify-between gap-3 pt-6">
            @if ($stay && $stay['free'] > 0)
                <p class="text-sm text-silver-600 dark:text-silver-300"><span class="font-semibold text-silver-950 dark:text-white">₦{{ number_format($stay['total']) }}</span> for {{ $stay['nights'] }} {{ str('night')->plural($stay['nights']) }}</p>
            @else
                <span></span>
            @endif
            <a href="{{ $url }}" wire:navigate.hover class="inline-flex items-center gap-2 text-sm font-medium text-crimson-600 transition hover:gap-3 dark:text-crimson-400">View room <x-icon name="arrow-right" class="size-4" /></a>
        </div>
    </div>
</article>
