<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
        <meta name="robots" content="noindex" />
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-zinc-950">
        <div class="grid min-h-svh lg:grid-cols-[1.1fr_1fr]">
            {{-- Photo panel (large screens) --}}
            <aside class="relative isolate hidden overflow-hidden bg-zinc-950 text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
                <img src="{{ \Database\Seeders\ContentSeeder::photo('1590381105924-c72589b9ef3f') }}" alt="" class="absolute inset-0 -z-10 size-full scale-105 object-cover opacity-55" />
                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-zinc-950 via-zinc-950/60 to-zinc-950/30"></div>
                <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_bottom_left,rgb(200_16_46/0.45),transparent_60%)]"></div>

                <a href="{{ route('home') }}" class="self-start" aria-label="{{ \App\Models\Setting::get('hotel_name') }} website">
                    <x-site-logo light />
                </a>

                <div class="max-w-md">
                    <p class="flex items-center gap-3 text-xs font-medium tracking-[0.32em] text-[#f28596] uppercase">
                        <span class="h-px w-8 bg-current"></span> Staff portal
                    </p>
                    <h2 class="mt-5 font-display text-5xl leading-[1.05] font-semibold text-balance">Run the hotel from one place.</h2>
                    <ul class="mt-8 space-y-3 text-zinc-300">
                        @foreach (['Confirm bookings and check guests in and out', 'See which rooms are free on the calendar', 'Update rooms, prices, photos and website text'] as $point)
                            <li class="flex items-center gap-3">
                                <span class="grid size-6 place-items-center rounded-full bg-[#c8102e] text-white"><flux:icon.check variant="micro" /></span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="text-xs tracking-[0.3em] text-zinc-500 uppercase">{{ \App\Models\Setting::get('city') }} · {{ \App\Models\Setting::get('state') }}</p>
            </aside>

            {{-- Form --}}
            <main class="relative flex flex-col items-center justify-center px-6 py-12 sm:px-10">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#8a0b20] via-[#c8102e] to-[#f5c400]"></div>

                <div class="w-full max-w-sm">
                    <a href="{{ route('home') }}" class="mb-10 flex justify-center rounded-2xl bg-zinc-950 px-5 py-4 lg:hidden" aria-label="{{ \App\Models\Setting::get('hotel_name') }} website">
                        <x-site-logo light />
                    </a>

                    <div class="flex flex-col gap-6">
                        {{ $slot }}
                    </div>
                </div>

                <p class="mt-12 text-center text-xs text-zinc-500">&copy; {{ date('Y') }} {{ \App\Models\Setting::get('hotel_name') }}. Staff only.</p>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
