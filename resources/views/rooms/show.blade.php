<x-layouts::site :title="$room->name" :description="$room->tagline.' From ₦'.number_format($room->price).' per night at Muzzyworld Hotel, Awka.'" :image="$room->coverUrl()">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'HotelRoom',
            'name' => $room->name,
            'description' => $room->tagline,
            'image' => $room->photos->map->url()->all(),
            'bed' => $room->bed,
            'occupancy' => ['@type' => 'QuantitativeValue', 'maxValue' => $room->capacity()],
            'floorSize' => ['@type' => 'QuantitativeValue', 'value' => $room->size_sqm, 'unitCode' => 'MTK'],
            'offers' => ['@type' => 'Offer', 'price' => $room->price, 'priceCurrency' => 'NGN', 'unitText' => 'per night'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        <style>@media (max-width: 1023px) { body { padding-bottom: 4.5rem; } }</style>
    </x-slot:head>

    <x-page-hero eyebrow="Rooms & suites" :title="$room->name" :image="$room->coverUrl()" :text="$room->tagline">
        <div class="mt-8 flex flex-wrap gap-3 text-sm" data-reveal style="--delay: 450ms">
            @foreach ([['users', 'Up to '.$room->capacity().' guests'], ['bed', $room->bed], ['size', $room->size_sqm.' m²']] as [$icon, $text])
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 backdrop-blur"><x-icon :name="$icon" class="size-4 text-crimson-300" /> {{ $text }}</span>
            @endforeach
        </div>
    </x-page-hero>

    <section class="py-16 sm:py-20">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
            <div class="lg:col-span-2">
                {{-- Gallery --}}
                @if ($room->photos->isNotEmpty())
                    <div class="grid grid-cols-4 grid-rows-2 gap-3 sm:h-[460px]">
                        @foreach ($room->photos->take(5) as $i => $photo)
                            <a href="{{ $photo->url() }}" data-lightbox="room" data-caption="{{ $photo->caption ?: $room->name }}"
                                @class(['zoom-img relative overflow-hidden rounded-2xl', 'col-span-4 row-span-2 aspect-[4/3] sm:col-span-3 sm:aspect-auto' => $i === 0, 'hidden sm:block' => $i > 2, 'col-span-2 aspect-[4/3] sm:col-span-1 sm:aspect-auto' => $i > 0])
                                data-reveal="zoom" style="--delay: {{ $i * 80 }}ms">
                                <img src="{{ $photo->url($i > 0) }}" alt="{{ $photo->caption ?: $room->name }}" class="size-full object-cover" @if ($i > 0) loading="lazy" @endif />
                                @if ($i === 0 && $room->photos->count() > 1)
                                    <span class="absolute right-4 bottom-4 rounded-full bg-black/60 px-4 py-2 text-xs tracking-widest text-white uppercase backdrop-blur">{{ $room->photos->count() }} photos</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    @foreach ($room->photos->skip(5) as $photo)
                        <a href="{{ $photo->url() }}" data-lightbox="room" data-caption="{{ $photo->caption ?: $room->name }}" class="hidden"></a>
                    @endforeach
                @endif

                <div class="mt-12">
                    <p class="eyebrow" data-reveal>About this room</p>
                    @foreach (preg_split('/\R\s*\R/', $room->description) as $paragraph)
                        <p class="mt-5 text-lg leading-relaxed text-silver-600 dark:text-silver-300" data-reveal>{{ $paragraph }}</p>
                    @endforeach
                </div>

                <div class="mt-12">
                    <h2 class="font-display text-3xl font-semibold" data-reveal>Amenities</h2>
                    <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                        @foreach ($room->amenities ?? [] as $i => $amenity)
                            <li class="flex items-center gap-3 rounded-xl border border-silver-200 px-4 py-3 text-silver-700 dark:border-silver-800 dark:text-silver-200" data-reveal style="--delay: {{ ($i % 6) * 50 }}ms">
                                <x-icon name="check" class="size-4 shrink-0 text-crimson-500" /> {{ $amenity }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-12 grid gap-4 rounded-3xl bg-silver-100 p-6 sm:grid-cols-3 dark:bg-silver-900">
                    <div><p class="field-label">Check-in</p><p class="font-medium">From {{ \Illuminate\Support\Carbon::parse(\App\Models\Setting::get('check_in_time'))->format('g:ia') }}</p></div>
                    <div><p class="field-label">Check-out</p><p class="font-medium">By {{ \Illuminate\Support\Carbon::parse(\App\Models\Setting::get('check_out_time'))->format('g:ia') }}</p></div>
                    <div><p class="field-label">Payment</p><p class="font-medium">Pay at the hotel</p></div>
                </div>
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start" id="book">
                <livewire:booking-form :room-type="$room" :stay="$stay?->query()" />
            </aside>
        </div>
    </section>

    {{-- Phones: keep the way to the booking form in reach while reading about the room. --}}
    <div class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-between gap-3 border-t border-silver-200 bg-white/95 py-3 pr-20 pl-4 backdrop-blur lg:hidden dark:border-silver-800 dark:bg-silver-950/95">
        <p class="text-sm text-silver-600 dark:text-silver-300"><span class="font-display text-2xl font-semibold text-silver-950 dark:text-white">₦{{ number_format($room->price) }}</span> / night</p>
        <a href="#book" class="btn-primary !px-5 !py-2.5">Book now</a>
    </div>

    @if ($others->isNotEmpty())
        <section class="bg-silver-100 py-20 dark:bg-silver-900/50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="heading" data-split>You may also like</h2>
                <div class="mt-12 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($others as $i => $other)
                        <x-room-card :room="$other" :delay="$i * 120" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts::site>
