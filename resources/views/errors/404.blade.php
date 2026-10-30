<x-layouts::site title="Page not found" noindex>
    <section class="relative isolate flex min-h-[100svh] items-center overflow-hidden bg-silver-950 pt-28 pb-16 text-white">
        <img src="{{ \Database\Seeders\ContentSeeder::photo('1564501049412-61c2a3083791') }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-25" />
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_center,rgb(200_16_46/0.3),transparent_60%)]"></div>
        <div class="mx-auto max-w-3xl px-4 text-center">
            <p class="text-silver-sheen font-display text-[9rem] leading-none font-semibold sm:text-[13rem]">404</p>
            <h1 class="mt-2 font-display text-4xl font-semibold sm:text-5xl">This room doesn't exist</h1>
            <p class="mx-auto mt-5 max-w-lg text-lg text-silver-300">The page you were looking for has checked out. Let us show you somewhere more comfortable.</p>
            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <a href="{{ route('home') }}" class="btn-primary">Back to the lobby</a>
                <a href="{{ route('rooms.index') }}" class="btn-light">See our rooms</a>
            </div>
        </div>
    </section>
</x-layouts::site>
