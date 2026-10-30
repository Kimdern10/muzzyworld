<section class="relative isolate overflow-hidden bg-crimson-700 py-20 text-white">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_20%_120%,rgb(255_255_255/0.18),transparent_45%),linear-gradient(120deg,#8a0b20,#c8102e_55%,#640818)]"></div>
    <div class="mx-auto flex max-w-7xl flex-col items-start gap-8 px-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
        <div>
            <h2 class="font-display text-4xl font-semibold text-balance sm:text-5xl" data-split>Your royal stay at Muzzy World awaits</h2>
            <p class="mt-3 text-crimson-100" data-reveal>{{ \App\Models\Setting::get('booking_note') }}</p>
        </div>
        <div class="flex flex-wrap gap-3" data-reveal>
            <a href="{{ route('rooms.index') }}" wire:navigate.hover class="btn bg-white text-crimson-700 hover:bg-silver-100">Book your stay <x-icon name="arrow-right" class="size-4" /></a>
            <a href="{{ route('booking.manage') }}" wire:navigate.hover class="btn-light">Manage my booking</a>
        </div>
    </div>
</section>
