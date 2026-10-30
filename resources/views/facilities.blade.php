<x-layouts::site title="Facilities" description="Restaurant, bar & nightclub, gym, spa, barbing salon, cyber café and an event hall at Muzzy World, Nibo.">
    <x-page-hero eyebrow="Facilities" title="Dine, dance, unwind and celebrate" :image="\Database\Seeders\ContentSeeder::photo('1566737236500-c8ac43014a67')"
        text="From local and intercontinental dishes to a workout, a fresh cut, a spa treatment and a night at the club, there is always something to enjoy." />

    <section class="py-20 sm:py-28">
        <div class="mx-auto max-w-7xl space-y-24 px-4 sm:space-y-32 sm:px-6 lg:px-8">
            @foreach ($facilities as $i => $facility)
                <article id="{{ $facility->slug }}" class="grid scroll-mt-28 items-center gap-10 lg:grid-cols-2 lg:gap-16">
                    <div @class(['relative', 'lg:order-2' => $i % 2 === 1])>
                        <div class="aspect-[5/4] overflow-hidden rounded-[2rem]" data-reveal="curtain">
                            <img src="{{ $facility->imageUrl() }}" alt="{{ $facility->name }}" loading="lazy" class="h-[115%] w-full object-cover" data-parallax="0.08" />
                        </div>
                        <span @class(['absolute -bottom-6 grid size-20 place-items-center rounded-3xl bg-crimson-600 text-white shadow-2xl shadow-crimson-900/30', '-right-2 sm:-right-6' => $i % 2 === 0, '-left-2 sm:-left-6' => $i % 2 === 1]) data-reveal="zoom" style="--delay: 400ms">
                            <x-icon :name="$facility->icon" class="size-9" />
                        </span>
                    </div>
                    <div>
                        <p class="font-display text-7xl font-semibold text-silver-200 dark:text-silver-800" data-reveal>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</p>
                        <h2 class="heading -mt-6" data-split>{{ $facility->name }}</h2>
                        <p class="mt-6 text-lg leading-relaxed text-silver-600 dark:text-silver-300" data-reveal>{{ $facility->summary }}</p>
                        @if ($facility->description)
                            <p class="mt-4 leading-relaxed text-silver-600 dark:text-silver-400" data-reveal>{{ $facility->description }}</p>
                        @endif
                        @if ($facility->hours)
                            <p class="mt-8 inline-flex items-center gap-3 rounded-full border border-silver-200 px-5 py-2.5 text-sm dark:border-silver-800" data-reveal><x-icon name="clock" class="size-4 text-crimson-500" /> {{ $facility->hours }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <x-cta-band />
</x-layouts::site>
