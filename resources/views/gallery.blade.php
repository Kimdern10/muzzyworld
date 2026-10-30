<x-layouts::site title="Gallery" description="Photos of rooms, dining, nightlife, the gym, spa and events at Muzzy World, Nibo.">
    <x-page-hero eyebrow="Gallery" title="Moments at Muzzy World" :image="\Database\Seeders\ContentSeeder::photo('1514525253161-7a46d19cd819')" />

    <section class="py-16 sm:py-24" data-gallery>
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Filter photos" data-reveal>
                <button type="button" data-filter="all" aria-pressed="true" class="rounded-full border border-silver-300 px-5 py-2 text-sm transition hover:border-crimson-500 aria-pressed:border-crimson-600 aria-pressed:bg-crimson-600 aria-pressed:text-white dark:border-silver-700">All</button>
                @foreach ($categories as $category)
                    <button type="button" data-filter="{{ $category }}" aria-pressed="false" class="rounded-full border border-silver-300 px-5 py-2 text-sm transition hover:border-crimson-500 aria-pressed:border-crimson-600 aria-pressed:bg-crimson-600 aria-pressed:text-white dark:border-silver-700">{{ $category }}</button>
                @endforeach
            </div>

            <div class="mt-10 columns-1 gap-4 sm:columns-2 lg:columns-3">
                @foreach ($images as $i => $image)
                    <a href="{{ $image->url() }}" data-lightbox="gallery" data-caption="{{ $image->caption }}" data-category="{{ $image->category }}"
                        class="zoom-img group relative mb-4 block break-inside-avoid overflow-hidden rounded-2xl" data-reveal="zoom" style="--delay: {{ ($i % 3) * 90 }}ms">
                        <img src="{{ $image->url(true) }}" alt="{{ $image->caption }}" loading="lazy" @class(['w-full object-cover', 'aspect-[3/4]' => $i % 3 === 0, 'aspect-[4/3]' => $i % 3 === 1, 'aspect-square' => $i % 3 === 2]) />
                        <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-4 text-sm text-white opacity-0 transition duration-500 group-hover:opacity-100">
                            <span class="block text-[0.65rem] tracking-[0.25em] text-crimson-300 uppercase">{{ $image->category }}</span>{{ $image->caption }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts::site>
