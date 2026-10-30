@props(['light' => false, 'compact' => false])

{{-- Muzzy World logo, drawn after the sign on the building: a white disc with a red script "M",
     then "uzzy" in bold italic and a slanted yellow "WORLD" badge with red letters. --}}
<span {{ $attributes->merge(['class' => 'group inline-flex items-center gap-1.5']) }}>
    <svg viewBox="0 0 64 64" class="size-14 shrink-0 drop-shadow-[0_4px_10px_rgb(0_0_0/0.25)] transition duration-700 ease-luxe group-hover:-rotate-6" aria-hidden="true">
        <circle cx="32" cy="32" r="30" fill="#ffffff" />
        <circle cx="32" cy="32" r="30" fill="none" stroke="#dde0e5" stroke-width="1.5" />
        <path d="M12 45c3-11 6.5-20 10.5-24 3-3 5.2-0.5 3.6 8.4L23 42c4-12 9-21 14-22 4-.8 4.2 4.6 2.5 11.5L37 42c4-12 9-21 14-21 4 0 3.4 7 1.4 13.5-1.6 5.4-1.4 9.5 2.6 8.6"
            fill="none" stroke="#d7192a" stroke-width="5.2" stroke-linecap="round" stroke-linejoin="round" />
    </svg>

    @unless ($compact)
        <span class="flex flex-col items-start leading-none">
            <span @class([
                'font-sans text-[2.1rem] font-semibold italic tracking-tight',
                'text-white' => $light,
                'text-silver-950 dark:text-white' => ! $light,
            ])>uzzy</span>
            <span class="-mt-0.5 ml-1 -skew-x-12 rounded-[3px] bg-[#f5c400] px-2 py-[3px] shadow-sm shadow-black/30">
                <span class="block skew-x-12 text-[0.72rem] font-bold tracking-[0.24em] text-[#d7192a] uppercase">World</span>
            </span>
        </span>
    @endunless
</span>
