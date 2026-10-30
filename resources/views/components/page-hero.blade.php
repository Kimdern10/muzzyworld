@props(['title', 'eyebrow' => null, 'image' => null, 'text' => null])

{{-- Dark banner at the top of inner pages, so the white header always reads well. --}}
<section class="relative isolate overflow-hidden bg-silver-950 pt-40 pb-20 text-white sm:pt-48 sm:pb-28">
    @if ($image)
        <div class="absolute inset-0 -z-10 overflow-hidden">
            <img src="{{ $image }}" alt="" class="h-[120%] w-full object-cover opacity-45" data-parallax="0.2" />
        </div>
    @endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-silver-950/70 via-silver-950/50 to-silver-950"></div>
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,rgb(200_16_46/0.3),transparent_55%)]"></div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @if ($eyebrow)
            <p class="eyebrow !text-crimson-300" data-reveal>{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-5 max-w-4xl font-display text-5xl leading-[1.02] font-semibold text-balance sm:text-6xl lg:text-7xl" data-split>{{ $title }}</h1>
        @if ($text)
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-silver-300" data-reveal style="--delay: 300ms">{{ $text }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
