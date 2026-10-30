@php($s = \App\Models\Setting::values())

<x-layouts::site title="Events & weddings" description="Host weddings, traditional ceremonies, parties and community events in the event hall at Muzzy World, Nibo.">
    <x-page-hero eyebrow="Events" :title="$s['events_title']" :image="\Database\Seeders\ContentSeeder::photo('1519167758481-83f550bb49b3')" :text="$s['events_text']">
        <a href="#enquire" class="btn-primary mt-10" data-reveal style="--delay: 500ms">Request a quote <x-icon name="arrow-right" class="size-4" /></a>
    </x-page-hero>

    <section class="py-20 sm:py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Weddings', 'Receptions and ceremonies with catering from our kitchen and drinks from our bar.', '1464366400600-7168b8af9bc3'],
                    ['Ceremonies', 'Traditional marriages, chieftaincy and family celebrations.', '1519167758481-83f550bb49b3'],
                    ['Parties', 'Birthdays, anniversaries and send-forths, then on to the nightclub.', '1514525253161-7a46d19cd819'],
                    ['Community', 'Town meetings, church and age-grade events, launches and seminars.', '1540575467063-178a50c2df87'],
                ] as $i => [$title, $text, $photo])
                    <div class="group zoom-img relative isolate flex aspect-[3/4] flex-col justify-end overflow-hidden rounded-3xl p-6 text-white" data-reveal style="--delay: {{ $i * 100 }}ms">
                        <img src="{{ \Database\Seeders\ContentSeeder::photo($photo) }}" alt="" loading="lazy" class="absolute inset-0 -z-10 size-full object-cover" />
                        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>
                        <h2 class="font-display text-3xl font-semibold">{{ $title }}</h2>
                        <p class="mt-2 text-sm text-silver-200">{{ $text }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-20 grid gap-px overflow-hidden rounded-3xl border border-silver-200 bg-silver-200 sm:grid-cols-2 lg:grid-cols-4 dark:border-silver-800 dark:bg-silver-800">
                @foreach ([['24/7', 'uninterrupted power'], ['In-house', 'chefs & catering'], ['Bar', 'and nightclub on site'], ['Rooms', 'for your guests']] as $i => [$value, $label])
                    <div class="bg-white p-8 text-center dark:bg-silver-950" data-reveal style="--delay: {{ $i * 80 }}ms">
                        <p class="font-display text-5xl font-semibold text-crimson-600 dark:text-crimson-400">{{ $value }}</p>
                        <p class="mt-2 text-xs tracking-[0.25em] text-silver-500 uppercase">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="enquire" class="scroll-mt-24 bg-silver-100 py-20 sm:py-28 dark:bg-silver-900/50">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
            <div class="lg:col-span-2">
                <p class="eyebrow" data-reveal>Plan your event</p>
                <h2 class="heading mt-5" data-split>Tell us what you have in mind</h2>
                <p class="mt-6 text-lg leading-relaxed text-silver-600 dark:text-silver-300" data-reveal>Our events team replies within one working day with availability, menu options and a clear quote. Prefer to talk? Call {{ $s['phone'] }}.</p>
                <ul class="mt-8 space-y-3 text-silver-700 dark:text-silver-200" data-reveal>
                    @foreach (['Indoor hall with 24-hour power', 'Local and intercontinental catering', 'Bar service and an after-party at the club', 'Rooms, spa and barbing salon for your guests'] as $point)
                        <li class="flex items-center gap-3"><x-icon name="check" class="size-5 text-crimson-500" /> {{ $point }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="lg:col-span-3" data-reveal>
                <livewire:enquiry-form type="event" />
            </div>
        </div>
    </section>
</x-layouts::site>
