@props(['light' => false, 'compact' => false])

{{-- Muzzyworld crest: a brushed-silver ring around a crimson "M" with a small crown, plus the wordmark. --}}
<span {{ $attributes->merge(['class' => 'group inline-flex items-center gap-3']) }}>
    <svg viewBox="0 0 64 64" class="size-11 shrink-0 transition duration-700 ease-luxe group-hover:rotate-[8deg]" aria-hidden="true">
        <defs>
            <linearGradient id="mz-silver" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#f7f8fa" />
                <stop offset=".35" stop-color="#a0a6b0" />
                <stop offset=".6" stop-color="#ffffff" />
                <stop offset="1" stop-color="#7d838e" />
            </linearGradient>
            <linearGradient id="mz-red" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#e44861" />
                <stop offset=".55" stop-color="#c8102e" />
                <stop offset="1" stop-color="#8a0b20" />
            </linearGradient>
        </defs>
        <circle cx="32" cy="32" r="30" fill="url(#mz-silver)" />
        <circle cx="32" cy="32" r="26.5" fill="#0e0f11" />
        <circle cx="32" cy="32" r="24.5" fill="none" stroke="url(#mz-silver)" stroke-width=".8" stroke-dasharray="1.5 2.5" />
        <path d="M24 17.5l3 3.2 5-4.7 5 4.7 3-3.2-1.2 5.3H25.2z" fill="url(#mz-silver)" />
        <path d="M17 46V25.5h5.2L32 38l9.8-12.5H47V46h-5.4V34.2L32 46.2 22.4 34.2V46z" fill="url(#mz-red)" />
    </svg>

    @unless ($compact)
        <span class="flex flex-col leading-none">
            <span @class([
                'font-display text-[1.45rem] font-bold tracking-[0.14em] uppercase',
                'text-silver-sheen' => $light,
                'text-silver-sheen-dark dark:text-silver-sheen' => ! $light,
            ])>Muzzy<span class="text-crimson-500 [-webkit-text-fill-color:#e44861]">world</span></span>
            <span @class([
                'mt-1 text-[0.58rem] font-medium tracking-[0.42em] uppercase',
                'text-silver-300' => $light,
                'text-silver-500 dark:text-silver-400' => ! $light,
            ])>Hotel · Awka</span>
        </span>
    @endunless
</span>
