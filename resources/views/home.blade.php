@php
    $s = \App\Models\Setting::values();
    $heroImages = ['1551882547-ff40c63fe5fa', '1566737236500-c8ac43014a67', '1519167758481-83f550bb49b3'];
@endphp

<x-layouts::site>
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    </x-slot:head>

    {{-- Hero --}}
    <section class="relative isolate flex min-h-[100svh] flex-col justify-end overflow-hidden bg-silver-950 pt-32 pb-10 text-white" data-slideshow>
        <div class="absolute inset-0 -z-10">
            @foreach ($heroImages as $i => $photo)
                <div class="hero-slide absolute inset-0 overflow-hidden">
                    <img src="{{ \Database\Seeders\ContentSeeder::photo($photo) }}" alt="" class="size-full object-cover" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif />
                </div>
            @endforeach
        </div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-silver-950 via-silver-950/55 to-silver-950/30"></div>
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_bottom_left,rgb(200_16_46/0.38),transparent_60%)]"></div>

        {{-- Rotating seal --}}
        <div class="pointer-events-none absolute top-32 right-8 hidden xl:block" data-reveal="zoom" style="--delay: 900ms">
            <svg viewBox="0 0 200 200" class="animate-spin-slow size-40 text-silver-300/70">
                <defs><path id="seal" d="M100,100 m-78,0 a78,78 0 1,1 156,0 a78,78 0 1,1 -156,0" /></defs>
                <text font-size="13.5" letter-spacing="6" fill="currentColor" font-family="var(--font-sans)"><textPath href="#seal">MUZZY WORLD · NIBO · HOTEL · LEISURE · FITNESS ·</textPath></text>
            </svg>
            <x-site-logo compact class="absolute inset-0 m-auto size-11" />
        </div>

        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="eyebrow !text-crimson-300" data-reveal>{{ $s['hero_eyebrow'] }}</p>
            <h1 class="mt-6 max-w-5xl font-display text-[3.3rem] leading-[0.98] font-semibold text-balance sm:text-7xl lg:text-[6.5rem]" data-split>{{ $s['hero_title'] }}</h1>
            <div class="mt-8 flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <p class="max-w-xl text-lg leading-relaxed text-silver-300" data-reveal style="--delay: 500ms">{{ $s['hero_text'] }}</p>
                <div class="flex flex-wrap gap-3" data-reveal style="--delay: 650ms">
                    <a href="{{ route('rooms.index') }}" wire:navigate.hover class="btn-primary">Explore rooms <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ route('events') }}" wire:navigate.hover class="btn-light">Plan an event</a>
                </div>
            </div>

            <x-stay-search glass class="mt-12" data-reveal style="--delay: 800ms" />

            <div class="mt-8 flex items-center justify-between">
                <div class="flex gap-2">
                    @foreach ($heroImages as $i => $photo)
                        <button type="button" data-slide-dot class="h-1 w-8 rounded-full bg-white/30 transition-all duration-700 [&.is-active]:w-14 [&.is-active]:bg-crimson-500" aria-label="Show photo {{ $i + 1 }}"></button>
                    @endforeach
                </div>
                <a href="#welcome" class="hidden items-center gap-3 text-xs tracking-[0.3em] text-silver-400 uppercase sm:flex">
                    Scroll
                    <span class="relative h-8 w-5 rounded-full border border-silver-500"><span class="scroll-dot absolute top-1.5 left-1/2 -ml-0.5 size-1 rounded-full bg-white"></span></span>
                </a>
            </div>
        </div>
    </section>

    {{-- Stats --}}
    <section class="border-b border-silver-200 bg-white dark:border-silver-800 dark:bg-silver-900">
        <div class="mx-auto grid max-w-7xl grid-cols-2 divide-silver-200 px-4 sm:px-6 lg:grid-cols-4 lg:divide-x lg:px-8 dark:divide-silver-800">
            @foreach ([[$roomCount, '', 'Rooms & suites'], [$facilities->count(), '', 'Facilities in one place'], [24, '/7', 'Power & security'], [4.9, '★', 'Guest rating']] as $i => [$value, $suffix, $label])
                <div class="px-4 py-10 text-center" data-reveal style="--delay: {{ $i * 100 }}ms">
                    <p class="font-display text-5xl font-semibold text-silver-950 dark:text-white"><span data-count="{{ $value }}">{{ $value }}</span><span class="text-crimson-500">{{ $suffix }}</span></p>
                    <p class="mt-2 text-xs tracking-[0.25em] text-silver-500 uppercase">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Welcome --}}
    <section id="welcome" class="overflow-hidden py-24 sm:py-32">
        <div class="mx-auto grid max-w-7xl items-center gap-16 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div class="relative h-[480px] sm:h-[560px]">
                <div class="absolute top-0 left-0 h-[78%] w-[72%] overflow-hidden rounded-[2rem]" data-reveal="curtain">
                    <img src="{{ \Database\Seeders\ContentSeeder::photo('1590381105924-c72589b9ef3f') }}" alt="The hotel lobby" loading="lazy" class="h-[115%] w-full object-cover" data-parallax="0.08" />
                </div>
                <div class="absolute right-0 bottom-0 h-[58%] w-[52%] overflow-hidden rounded-[2rem] border-8 border-silver-50 shadow-2xl dark:border-silver-950" data-reveal="curtain" style="--delay: 250ms">
                    <img src="{{ \Database\Seeders\ContentSeeder::photo('1590490360182-c33d57733427') }}" alt="A Deluxe Room" loading="lazy" class="size-full object-cover" />
                </div>
                <div class="animate-float absolute bottom-10 left-4 rounded-2xl bg-crimson-600 px-6 py-5 text-white shadow-2xl shadow-crimson-900/40 sm:left-10">
                    <p class="font-display text-4xl font-semibold">15 min</p>
                    <p class="text-xs tracking-[0.2em] text-crimson-100 uppercase">from Awka town</p>
                </div>
            </div>
            <div>
                <p class="eyebrow" data-reveal>Welcome to Muzzy World</p>
                <h2 class="heading mt-5" data-split>{{ $s['about_title'] }}</h2>
                @foreach (\App\Models\Setting::paragraphs('about_text') as $i => $paragraph)
                    <p class="mt-6 text-lg leading-relaxed text-silver-600 dark:text-silver-300" data-reveal style="--delay: {{ 150 + $i * 100 }}ms">{{ $paragraph }}</p>
                @endforeach
                <ul class="mt-8 grid gap-3 sm:grid-cols-2" data-reveal style="--delay: 350ms">
                    @foreach (['24-hour power & Wi-Fi', 'Breakfast included', 'Secure gated parking', 'Pay at the hotel'] as $point)
                        <li class="flex items-center gap-3 text-silver-700 dark:text-silver-200"><span class="grid size-7 place-items-center rounded-full bg-crimson-50 text-crimson-600 dark:bg-crimson-900/40 dark:text-crimson-300"><x-icon name="check" class="size-4" /></span>{{ $point }}</li>
                    @endforeach
                </ul>
                <div class="mt-10 flex flex-wrap gap-3" data-reveal style="--delay: 450ms">
                    <a href="{{ route('facilities') }}" wire:navigate.hover class="btn-ghost">Our facilities</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Rooms --}}
    <section class="bg-silver-100 py-24 sm:py-32 dark:bg-silver-900/50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow" data-reveal>Rooms & suites</p>
                    <h2 class="heading mt-5 max-w-2xl" data-split>Rest beautifully, from Standard to Presidential</h2>
                </div>
                <a href="{{ route('rooms.index') }}" wire:navigate.hover class="btn-ghost shrink-0" data-reveal>See all rooms <x-icon name="arrow-right" class="size-4" /></a>
            </div>
            <div class="mt-14 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($roomTypes as $i => $room)
                    <x-room-card :room="$room" :delay="($i % 3) * 120" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- Facilities marquee + grid --}}
    <section class="overflow-hidden py-24 sm:py-32">
        <div class="marquee mb-20 border-y border-silver-200 py-6 dark:border-silver-800" aria-hidden="true">
            <div class="marquee-track flex w-max gap-12 font-display text-4xl text-silver-300 italic sm:text-5xl dark:text-silver-700">
                @foreach (range(1, 2) as $loopIndex)
                    @foreach ($facilities as $facility)
                        <span class="flex items-center gap-12 whitespace-nowrap">{{ $facility->name }} <span class="text-crimson-500 not-italic">✦</span></span>
                    @endforeach
                @endforeach
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="eyebrow" data-reveal>Facilities</p>
                <h2 class="heading mt-5" data-split>Everything you need, under one roof</h2>
            </div>
            <div class="mt-14 grid gap-px overflow-hidden rounded-3xl border border-silver-200 bg-silver-200 sm:grid-cols-2 lg:grid-cols-3 dark:border-silver-800 dark:bg-silver-800">
                @foreach ($facilities as $i => $facility)
                    <a href="{{ route('facilities') }}#{{ $facility->slug }}" wire:navigate.hover class="group relative isolate overflow-hidden bg-white p-8 transition duration-700 hover:text-white dark:bg-silver-950" data-reveal style="--delay: {{ ($i % 3) * 100 }}ms">
                        <img src="{{ $facility->imageUrl(true) }}" alt="" loading="lazy" class="absolute inset-0 -z-10 size-full scale-110 object-cover opacity-0 transition duration-1000 ease-luxe group-hover:scale-100 group-hover:opacity-100" />
                        <div class="absolute inset-0 -z-10 bg-silver-950/70 opacity-0 transition duration-700 group-hover:opacity-100"></div>
                        <span class="grid size-14 place-items-center rounded-2xl bg-crimson-50 text-crimson-600 transition group-hover:bg-crimson-600 group-hover:text-white dark:bg-crimson-900/30 dark:text-crimson-300"><x-icon :name="$facility->icon" class="size-7" /></span>
                        <h3 class="mt-6 font-display text-2xl font-semibold">{{ $facility->name }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-silver-600 transition group-hover:text-silver-200 dark:text-silver-400">{{ $facility->summary }}</p>
                        @if ($facility->hours)
                            <p class="mt-5 inline-flex items-center gap-2 text-xs tracking-widest text-silver-500 uppercase group-hover:text-silver-300"><x-icon name="clock" class="size-4" /> {{ $facility->hours }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Restaurant & events --}}
    <section class="relative isolate overflow-hidden bg-silver-950 py-24 text-white sm:py-32">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_left,rgb(200_16_46/0.25),transparent_50%)]"></div>
        <div class="mx-auto grid max-w-7xl gap-20 px-4 sm:px-6 lg:px-8">
            @foreach ([
                ['Dining', $s['restaurant_title'], $s['restaurant_text'], '1566737236500-c8ac43014a67', 'facilities', 'See dining & nightlife'],
                ['Events', $s['events_title'], $s['events_text'], '1464366400600-7168b8af9bc3', 'events', 'Plan your event'],
            ] as $i => [$eyebrow, $title, $text, $photo, $route, $cta])
                <div class="grid items-center gap-12 lg:grid-cols-2">
                    <div @class(['relative aspect-[5/4] overflow-hidden rounded-[2rem]', 'lg:order-2' => $i === 1]) data-reveal="curtain">
                        <img src="{{ \Database\Seeders\ContentSeeder::photo($photo) }}" alt="" loading="lazy" class="h-[115%] w-full object-cover" data-parallax="0.1" />
                    </div>
                    <div>
                        <p class="eyebrow !text-crimson-300" data-reveal>{{ $eyebrow }}</p>
                        <h2 class="mt-5 font-display text-4xl leading-tight font-semibold text-balance sm:text-5xl" data-split>{{ $title }}</h2>
                        <p class="mt-6 text-lg leading-relaxed text-silver-300" data-reveal>{{ $text }}</p>
                        <a href="{{ route($route) }}" wire:navigate.hover class="btn-light mt-10" data-reveal>{{ $cta }} <x-icon name="arrow-right" class="size-4" /></a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Gallery --}}
    <section class="py-24 sm:py-32">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow" data-reveal>Gallery</p>
                    <h2 class="heading mt-5" data-split>A glimpse of Muzzy World</h2>
                </div>
                <a href="{{ route('gallery') }}" wire:navigate.hover class="btn-ghost shrink-0" data-reveal>Full gallery</a>
            </div>
            <div class="mt-14 grid auto-rows-[180px] grid-cols-2 gap-4 sm:auto-rows-[220px] lg:grid-cols-4">
                @foreach ($gallery as $i => $image)
                    <a href="{{ $image->url() }}" data-lightbox="home" data-caption="{{ $image->caption }}"
                        @class(['zoom-img group relative overflow-hidden rounded-2xl', 'row-span-2' => in_array($i, [0, 5]), 'col-span-2' => $i === 3])
                        data-reveal="zoom" style="--delay: {{ ($i % 4) * 90 }}ms">
                        <img src="{{ $image->url(true) }}" alt="{{ $image->caption }}" loading="lazy" class="size-full object-cover" />
                        <span class="absolute inset-x-0 bottom-0 translate-y-full bg-gradient-to-t from-black/80 to-transparent p-4 text-sm text-white transition duration-500 group-hover:translate-y-0">{{ $image->caption }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Testimonials --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-silver-100 py-24 sm:py-32 dark:bg-silver-900/50">
            <div class="mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8" data-slider>
                <p class="eyebrow justify-center" data-reveal>Guest stories</p>
                <div class="ornament mx-auto mt-8 max-w-xs"><x-icon name="star" class="size-5 fill-current" /></div>
                <div class="mt-8 overflow-hidden">
                    <div class="slider-track flex">
                        @foreach ($testimonials as $testimonial)
                            <figure class="w-full shrink-0 px-2">
                                <blockquote class="font-display text-2xl leading-snug text-balance text-silver-900 italic sm:text-4xl dark:text-white">“{{ $testimonial->quote }}”</blockquote>
                                <figcaption class="mt-8">
                                    <span class="flex justify-center gap-1 text-crimson-500">@for ($i = 0; $i < $testimonial->rating; $i++)<x-icon name="star" class="size-4 fill-current" />@endfor</span>
                                    <span class="mt-3 block font-medium text-silver-900 dark:text-white">{{ $testimonial->name }}</span>
                                    <span class="text-sm text-silver-500">{{ $testimonial->location }}</span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
                <div class="mt-10 flex items-center justify-center gap-4">
                    <button type="button" data-slider-prev class="grid size-11 place-items-center rounded-full border border-silver-300 transition hover:border-crimson-500 hover:text-crimson-600 dark:border-silver-700" aria-label="Previous review"><x-icon name="arrow-left" class="size-4" /></button>
                    <div class="flex gap-2">
                        @foreach ($testimonials as $i => $testimonial)
                            <button type="button" data-slider-dot class="h-1.5 w-1.5 rounded-full bg-silver-300 transition-all dark:bg-silver-700 [&.is-active]:w-8 [&.is-active]:bg-crimson-500" aria-label="Review {{ $i + 1 }}"></button>
                        @endforeach
                    </div>
                    <button type="button" data-slider-next class="grid size-11 place-items-center rounded-full border border-silver-300 transition hover:border-crimson-500 hover:text-crimson-600 dark:border-silver-700" aria-label="Next review"><x-icon name="arrow-right" class="size-4" /></button>
                </div>
            </div>
        </section>
    @endif

    {{-- Location --}}
    <section class="py-24 sm:py-32">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
            <div class="lg:col-span-2">
                <p class="eyebrow" data-reveal>Location</p>
                <h2 class="heading mt-5" data-split>At the Eke-Nibo junction</h2>
                <ul class="mt-10 space-y-6" data-reveal>
                    <li class="flex gap-4"><span class="grid size-11 shrink-0 place-items-center rounded-full bg-crimson-50 text-crimson-600 dark:bg-crimson-900/30 dark:text-crimson-300"><x-icon name="map-pin" /></span><span><span class="block font-medium text-silver-900 dark:text-white">Address</span><span class="text-silver-600 dark:text-silver-400">{{ \App\Models\Setting::address() }}</span></span></li>
                    <li class="flex gap-4"><span class="grid size-11 shrink-0 place-items-center rounded-full bg-crimson-50 text-crimson-600 dark:bg-crimson-900/30 dark:text-crimson-300"><x-icon name="phone" /></span><span><span class="block font-medium text-silver-900 dark:text-white">Reservations</span><a href="tel:{{ preg_replace('/\s+/', '', $s['phone']) }}" class="text-silver-600 hover:text-crimson-600 dark:text-silver-400">{{ $s['phone'] }}</a></span></li>
                    <li class="flex gap-4"><span class="grid size-11 shrink-0 place-items-center rounded-full bg-crimson-50 text-crimson-600 dark:bg-crimson-900/30 dark:text-crimson-300"><x-icon name="truck" /></span><span><span class="block font-medium text-silver-900 dark:text-white">Getting here</span><span class="text-silver-600 dark:text-silver-400">On Mbaukwu Road by the Eke-Nibo junction: about 15 minutes from Awka town, 45 minutes from Onitsha and about an hour from Asaba airport.</span></span></li>
                </ul>
            </div>
            <div class="lg:col-span-3" data-reveal="zoom">
                <div data-map data-lat="{{ $s['latitude'] }}" data-lng="{{ $s['longitude'] }}" data-label="{{ $s['hotel_name'] }}" class="h-[420px] overflow-hidden rounded-[2rem] border border-silver-200 bg-silver-200 dark:border-silver-800 dark:bg-silver-800" role="img" aria-label="Map showing {{ $s['hotel_name'] }}"></div>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    @if ($faqs->isNotEmpty())
        <section class="bg-silver-100 py-24 sm:py-32 dark:bg-silver-900/50">
            <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
                <div>
                    <p class="eyebrow" data-reveal>Good to know</p>
                    <h2 class="heading mt-5" data-split>Questions guests ask</h2>
                    <p class="mt-6 text-silver-600 dark:text-silver-400" data-reveal>Can't find your answer? <a href="{{ route('contact') }}" wire:navigate.hover class="text-crimson-600 underline underline-offset-4 dark:text-crimson-400">Send us a message</a>.</p>
                </div>
                <div class="divide-y divide-silver-200 border-y border-silver-200 lg:col-span-2 dark:divide-silver-800 dark:border-silver-800">
                    @foreach ($faqs as $i => $faq)
                        <details class="group py-6" data-reveal style="--delay: {{ $i * 60 }}ms">
                            <summary class="flex cursor-pointer items-center justify-between gap-6 font-display text-xl font-semibold text-silver-950 sm:text-2xl dark:text-white">
                                {{ $faq->question }}
                                <span class="faq-icon grid size-9 shrink-0 place-items-center rounded-full border border-silver-300 text-crimson-600 transition duration-500 dark:border-silver-700"><x-icon name="plus" class="size-4" /></span>
                            </summary>
                            <p class="mt-4 max-w-2xl leading-relaxed text-silver-600 dark:text-silver-400">{{ $faq->answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-band />
</x-layouts::site>
