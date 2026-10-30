@php($s = \App\Models\Setting::values())

<x-layouts::site title="Contact us" description="Call, email or message Muzzyworld Hotel in Awka, Anambra State. Find directions and opening hours.">
    <x-page-hero eyebrow="Contact" title="We'd love to hear from you" :image="\Database\Seeders\ContentSeeder::photo('1542314831-068cd1dbfeeb')"
        text="Reservations, airport transfers, group bookings or just a question: our front desk is open 24 hours." />

    <section class="py-16 sm:py-24">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
            <div class="space-y-4 lg:col-span-2">
                @foreach ([
                    ['phone', 'Call reservations', $s['phone'], 'tel:'.preg_replace('/\s+/', '', $s['phone'])],
                    ['mail', 'Email', $s['email'], 'mailto:'.$s['email']],
                    ['map-pin', 'Visit us', \App\Models\Setting::address(), null],
                    ['clock', 'Front desk', 'Open 24 hours, 7 days a week', null],
                ] as $i => [$icon, $label, $value, $href])
                    <div class="card flex gap-4 p-5" data-reveal style="--delay: {{ $i * 80 }}ms">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-crimson-50 text-crimson-600 dark:bg-crimson-900/30 dark:text-crimson-300"><x-icon :name="$icon" /></span>
                        <div class="min-w-0">
                            <p class="field-label !mb-0.5">{{ $label }}</p>
                            @if ($href)
                                <a href="{{ $href }}" class="font-medium break-words hover:text-crimson-600">{{ $value }}</a>
                            @else
                                <p class="font-medium">{{ $value }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="lg:col-span-3" data-reveal>
                <livewire:enquiry-form type="contact" />
            </div>
        </div>

        <div class="mx-auto mt-16 max-w-7xl px-4 sm:px-6 lg:px-8" data-reveal="zoom">
            <div data-map data-lat="{{ $s['latitude'] }}" data-lng="{{ $s['longitude'] }}" data-label="{{ $s['hotel_name'] }}" class="h-[420px] overflow-hidden rounded-[2rem] border border-silver-200 bg-silver-200 dark:border-silver-800 dark:bg-silver-800" role="img" aria-label="Map showing {{ $s['hotel_name'] }}"></div>
            <a href="https://www.openstreetmap.org/directions?to={{ $s['latitude'] }}%2C{{ $s['longitude'] }}" target="_blank" rel="noopener" class="mt-4 inline-flex items-center gap-2 text-sm text-crimson-600 dark:text-crimson-400">Get directions <x-icon name="arrow-right" class="size-4" /></a>
        </div>
    </section>
</x-layouts::site>
