@props(['title' => null, 'description' => null, 'image' => null, 'noindex' => false])

@php
    $s = \App\Models\Setting::values();
    $pageTitle = $title ? $title.' · '.$s['hotel_name'] : $s['hotel_name'].' · '.$s['seo_title'];
    $pageDescription = $description ?: $s['seo_description'];
    $pageImage = $image ?: \Database\Seeders\ContentSeeder::photo('1551882547-ff40c63fe5fa');
    $links = [
        ['Home', 'home'],
        ['Rooms & Suites', 'rooms.index'],
        ['Facilities', 'facilities'],
        ['Events', 'events'],
        ['Gallery', 'gallery'],
        ['Contact', 'contact'],
    ];
@endphp

<!DOCTYPE html>
<html lang="en-NG">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $pageDescription }}" />
        <link rel="canonical" href="{{ url()->current() }}" />
        @if ($noindex)
            <meta name="robots" content="noindex" />
        @endif
        <meta property="og:type" content="website" />
        <meta property="og:site_name" content="{{ $s['hotel_name'] }}" />
        <meta property="og:title" content="{{ $pageTitle }}" />
        <meta property="og:description" content="{{ $pageDescription }}" />
        <meta property="og:url" content="{{ url()->current() }}" />
        <meta property="og:image" content="{{ $pageImage }}" />
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="theme-color" content="#0e0f11" />
        <link rel="icon" href="/favicon.svg" type="image/svg+xml" />

        <script>
            (() => {
                let mode = null;
                try { mode = localStorage.getItem('flux.appearance'); } catch (e) {}
                const dark = mode === 'dark' || (mode !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.classList.add('js');
            })();
        </script>

        @fonts
        @vite(['resources/css/site.css', 'resources/js/site.js'])
        @livewireStyles
        {{ $head ?? '' }}
    </head>
    <body class="min-h-screen">
        <a href="#main" class="sr-only z-[100] rounded-full bg-crimson-600 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>

        {{-- Header --}}
        <header data-header class="site-header fixed inset-x-0 top-0 z-50 py-5 text-white [&.is-scrolled]:bg-silver-950/85 [&.is-scrolled]:py-3 [&.is-scrolled]:shadow-2xl [&.is-scrolled]:shadow-black/30 [&.is-scrolled]:backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" wire:navigate.hover aria-label="{{ $s['hotel_name'] }} home">
                    <x-site-logo light />
                </a>

                <nav class="hidden items-center gap-8 text-[0.8rem] font-medium tracking-[0.14em] uppercase lg:flex" aria-label="Main">
                    @foreach ($links as [$label, $route])
                        <a href="{{ route($route) }}" wire:navigate.hover class="nav-link text-silver-200 transition hover:text-white" @if (request()->routeIs($route === 'rooms.index' ? 'rooms.*' : $route)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    <button type="button" data-theme-toggle class="grid size-10 place-items-center rounded-full text-silver-200 transition hover:bg-white/10 hover:text-white" aria-label="Switch light or dark mode">
                        <x-icon name="moon" class="size-5 dark:hidden" />
                        <x-icon name="sun" class="hidden size-5 dark:block" />
                    </button>
                    <a href="{{ route('rooms.index') }}" wire:navigate.hover class="btn-primary hidden !px-5 !py-2.5 sm:inline-flex">Book now</a>
                    <button type="button" data-menu-toggle class="grid size-10 place-items-center rounded-full text-white transition hover:bg-white/10 lg:hidden" aria-label="Open menu" aria-expanded="false">
                        <x-icon name="menu" class="size-6" />
                    </button>
                </div>
            </div>
        </header>

        {{-- Mobile menu --}}
        <div data-mobile-menu class="pointer-events-none fixed inset-0 z-[60] flex flex-col bg-silver-950/97 px-6 pt-6 pb-10 text-white opacity-0 backdrop-blur-xl transition-opacity duration-500 lg:hidden">
            <div class="flex items-center justify-between">
                <x-site-logo light />
                <button type="button" data-menu-toggle class="grid size-11 place-items-center rounded-full border border-white/15" aria-label="Close menu">
                    <x-icon name="x" class="size-6" />
                </button>
            </div>
            <nav class="mt-12 flex flex-col gap-1" aria-label="Mobile">
                @foreach ([...$links, ['Manage my booking', 'booking.manage']] as [$label, $route])
                    <a href="{{ route($route) }}" wire:navigate data-menu-item class="translate-y-6 border-b border-white/10 py-4 font-display text-3xl opacity-0 transition duration-700 ease-luxe hover:text-crimson-300">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="mt-auto space-y-3 text-sm text-silver-300" data-menu-item>
                <a href="tel:{{ preg_replace('/\s+/', '', $s['phone']) }}" class="flex items-center gap-3"><x-icon name="phone" class="size-4 text-crimson-400" /> {{ $s['phone'] }}</a>
                <a href="{{ route('rooms.index') }}" wire:navigate class="btn-primary w-full">Book your stay</a>
            </div>
        </div>

        <main id="main">
            {{ $slot }}
        </main>

        {{-- Footer --}}
        <footer class="relative overflow-hidden bg-silver-950 text-silver-300">
            <div class="pointer-events-none absolute -top-40 -right-40 size-[28rem] rounded-full bg-crimson-700/20 blur-3xl"></div>
            <div class="relative mx-auto max-w-7xl px-4 pt-20 pb-10 sm:px-6 lg:px-8">
                <div class="grid gap-12 md:grid-cols-2 lg:grid-cols-12">
                    <div class="lg:col-span-4">
                        <x-site-logo light />
                        <p class="mt-6 max-w-sm leading-relaxed text-silver-400">{{ $s['tagline'] }}</p>
                        <div class="mt-6 flex gap-3">
                            @foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'x_url' => 'X', 'tiktok_url' => 'TikTok'] as $key => $label)
                                @if ($s[$key])
                                    <a href="{{ $s[$key] }}" target="_blank" rel="noopener" class="rounded-full border border-white/15 px-4 py-2 text-xs tracking-widest uppercase transition hover:border-crimson-400 hover:text-white">{{ $label }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <h2 class="text-xs font-medium tracking-[0.3em] text-white uppercase">Explore</h2>
                        <ul class="mt-5 space-y-3 text-sm">
                            @foreach ($links as [$label, $route])
                                <li><a href="{{ route($route) }}" wire:navigate.hover class="transition hover:text-crimson-300">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="lg:col-span-3">
                        <h2 class="text-xs font-medium tracking-[0.3em] text-white uppercase">Guests</h2>
                        <ul class="mt-5 space-y-3 text-sm">
                            <li><a href="{{ route('booking.manage') }}" wire:navigate.hover class="transition hover:text-crimson-300">Manage my booking</a></li>
                            <li><a href="{{ route('events') }}#enquire" wire:navigate.hover class="transition hover:text-crimson-300">Plan an event</a></li>
                            <li><a href="{{ route('privacy') }}" wire:navigate.hover class="transition hover:text-crimson-300">Privacy policy</a></li>
                            <li class="pt-2 text-silver-500">Check-in from {{ \Illuminate\Support\Carbon::parse($s['check_in_time'])->format('g:ia') }} · Check-out by {{ \Illuminate\Support\Carbon::parse($s['check_out_time'])->format('g:ia') }}</li>
                        </ul>
                    </div>

                    <div class="lg:col-span-3">
                        <h2 class="text-xs font-medium tracking-[0.3em] text-white uppercase">Contact</h2>
                        <ul class="mt-5 space-y-4 text-sm">
                            <li class="flex gap-3"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-crimson-400" /> {{ \App\Models\Setting::address() }}</li>
                            <li><a href="tel:{{ preg_replace('/\s+/', '', $s['phone']) }}" class="flex gap-3 hover:text-white"><x-icon name="phone" class="mt-0.5 size-4 shrink-0 text-crimson-400" /> {{ $s['phone'] }}</a></li>
                            <li><a href="mailto:{{ $s['email'] }}" class="flex gap-3 break-all hover:text-white"><x-icon name="mail" class="mt-0.5 size-4 shrink-0 text-crimson-400" /> {{ $s['email'] }}</a></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-16 flex flex-col gap-4 border-t border-white/10 pt-8 text-xs text-silver-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>&copy; {{ date('Y') }} {{ $s['hotel_name'] }}. All rights reserved.</p>
                    <p class="tracking-[0.3em] uppercase">Nibo · Awka South · Anambra</p>
                </div>
            </div>
        </footer>

        {{-- Staff shortcut back to the admin, shown only to logged-in staff --}}
        @if (auth()->user()?->is_admin)
            @php($pending = \App\Models\Booking::query()->where('status', \App\Enums\BookingStatus::Pending)->count())
            <a href="{{ route('admin.dashboard') }}" data-admin-shortcut
                aria-label="Admin dashboard"
                class="fixed bottom-20 left-4 z-40 flex items-center gap-3 rounded-full border border-white/10 bg-silver-950/95 p-2 text-sm text-white shadow-2xl shadow-black/40 backdrop-blur transition hover:-translate-y-0.5 hover:bg-silver-900 sm:left-6 sm:pr-4 lg:bottom-6">
                <img src="/favicon.svg" alt="" class="size-8" />
                <span class="hidden leading-tight sm:block">
                    <span class="block font-medium">Admin dashboard</span>
                    <span class="block text-xs text-silver-400">{{ auth()->user()->staffRole()?->label() }} · {{ str(auth()->user()->name)->before(' ') }}</span>
                </span>
                @if ($pending)
                    <span class="grid min-w-6 place-items-center rounded-full bg-crimson-600 px-1.5 py-0.5 text-xs font-semibold" title="{{ $pending }} {{ str('booking')->plural($pending) }} waiting for confirmation">{{ $pending }}</span>
                @endif
            </a>
        @endif

        {{-- WhatsApp button --}}
        @if ($s['whatsapp'])
            <a href="https://wa.me/{{ preg_replace('/\D/', '', $s['whatsapp']) }}?text={{ rawurlencode('Hello '.$s['hotel_name'].', I would like to make an enquiry.') }}" target="_blank" rel="noopener"
                class="animate-float fixed right-4 bottom-4 z-40 grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-xl shadow-black/30 transition hover:scale-110 sm:right-6 sm:bottom-6" aria-label="Chat with us on WhatsApp">
                <svg viewBox="0 0 24 24" class="size-7" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35M12.05 21.5h-.01a9.46 9.46 0 0 1-4.82-1.32l-.35-.21-3.58.94.96-3.49-.23-.36a9.44 9.44 0 0 1-1.45-5.04c0-5.22 4.25-9.47 9.48-9.47 2.53 0 4.91.99 6.7 2.78a9.4 9.4 0 0 1 2.77 6.7c0 5.23-4.25 9.47-9.47 9.47m8.06-17.53A11.32 11.32 0 0 0 12.05.63C5.77.63.66 5.74.66 12.02c0 2.01.52 3.97 1.52 5.69L.57 23.6l6.04-1.58a11.38 11.38 0 0 0 5.44 1.39h.01c6.28 0 11.39-5.11 11.39-11.39 0-3.04-1.18-5.9-3.34-8.05"/></svg>
            </a>
        @endif

        {{-- Lightbox --}}
        <div data-lightbox-root class="lightbox fixed inset-0 z-[70] flex items-center justify-center bg-black/92 p-4" role="dialog" aria-modal="true" aria-label="Photo viewer">
            <button type="button" data-lightbox-close class="absolute top-4 right-4 grid size-12 place-items-center rounded-full border border-white/20 text-white hover:bg-white/10" aria-label="Close"><x-icon name="x" class="size-6" /></button>
            <button type="button" data-lightbox-prev class="absolute left-2 grid size-12 place-items-center rounded-full border border-white/20 text-white hover:bg-white/10 sm:left-6" aria-label="Previous photo"><x-icon name="arrow-left" /></button>
            <figure class="max-w-6xl">
                <img src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" alt="" class="max-h-[80vh] w-auto rounded-2xl object-contain shadow-2xl" />
                <figcaption class="mt-4 flex justify-between gap-4 text-sm text-silver-300"><span data-lightbox-caption></span><span data-lightbox-count class="tracking-widest"></span></figcaption>
            </figure>
            <button type="button" data-lightbox-next class="absolute right-2 grid size-12 place-items-center rounded-full border border-white/20 text-white hover:bg-white/10 sm:right-6" aria-label="Next photo"><x-icon name="arrow-right" /></button>
        </div>

        @livewireScripts
    </body>
</html>
