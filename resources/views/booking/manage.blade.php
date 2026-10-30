<x-layouts::site title="Manage my booking" description="Look up your Muzzyworld Hotel booking to view, download or cancel it.">
    <x-page-hero eyebrow="Manage my booking" title="Find your booking" :image="\Database\Seeders\ContentSeeder::photo('1564501049412-61c2a3083791')"
        text="Enter the reference from your confirmation email (it starts with MZW-) and the email address you booked with." />

    <section class="py-16 sm:py-24">
        <div class="mx-auto grid max-w-5xl gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div data-reveal>
                <livewire:manage-booking />
            </div>
            <div class="space-y-6" data-reveal style="--delay: 150ms">
                @foreach ([
                    ['calendar', 'See your dates and status', 'Check whether your booking is confirmed, and your room details.'],
                    ['document', 'Download your confirmation', 'Get a PDF to show at reception or for your travel records.'],
                    ['x', 'Cancel if plans change', 'Cancel free of charge before arrival. To change dates, call us.'],
                ] as [$icon, $title, $text])
                    <div class="flex gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-crimson-50 text-crimson-600 dark:bg-crimson-900/30 dark:text-crimson-300"><x-icon :name="$icon" /></span>
                        <div>
                            <h2 class="font-display text-2xl font-semibold">{{ $title }}</h2>
                            <p class="mt-1 text-silver-600 dark:text-silver-400">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts::site>
