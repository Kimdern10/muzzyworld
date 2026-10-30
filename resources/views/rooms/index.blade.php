<x-layouts::site title="Rooms & suites" description="Compare rooms and suites at Muzzyworld Hotel, Awka, and check live availability and prices for your dates.">
    <x-page-hero eyebrow="Rooms & suites" title="Find the room that feels like yours" :image="\Database\Seeders\ContentSeeder::photo('1611892440504-42a792e24d32')"
        text="Every room includes breakfast, 24-hour power, fast Wi-Fi and daily housekeeping. Choose your dates to see live availability and prices." />

    <section class="relative z-10 -mt-12 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <x-stay-search :check-in="$stay?->checkIn->toDateString()" :check-out="$stay?->checkOut->toDateString()" :adults="$stay->adults ?? 2" :children="$stay->children ?? 0" />
        </div>
    </section>

    <section class="py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($stay)
                <p class="mb-10 text-silver-600 dark:text-silver-300" data-reveal>
                    Showing rooms for <strong class="font-medium text-silver-950 dark:text-white">{{ $stay->checkIn->format('D j M') }} – {{ $stay->checkOut->format('D j M Y') }}</strong>
                    ({{ $stay->nights() }} {{ str('night')->plural($stay->nights()) }}, {{ $stay->guests() }} {{ str('guest')->plural($stay->guests()) }}).
                    <a href="{{ route('rooms.index') }}" wire:navigate class="text-crimson-600 underline underline-offset-4 dark:text-crimson-400">Clear dates</a>
                </p>
            @elseif ($searched)
                <p class="mb-10 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200">
                    Please choose a check-in date from today and a check-out date after it (up to {{ \App\Support\Stay::MAX_NIGHTS }} nights).
                </p>
            @endif

            @if ($roomTypes->isEmpty())
                <div class="card p-12 text-center">
                    <h2 class="font-display text-3xl font-semibold">No room fits {{ $stay?->guests() }} guests</h2>
                    <p class="mt-3 text-silver-600 dark:text-silver-400">Try fewer guests per room, or <a href="{{ route('contact') }}" wire:navigate class="text-crimson-600 underline">contact us</a> about group bookings.</p>
                </div>
            @else
                <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($roomTypes as $i => $room)
                        <x-room-card :room="$room" :stay="$stays[$room->id] ?? null" :delay="($i % 3) * 120" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <x-cta-band />
</x-layouts::site>
