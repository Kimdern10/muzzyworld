@props(['checkIn' => null, 'checkOut' => null, 'adults' => 2, 'children' => 0, 'glass' => false])

<form action="{{ route('rooms.index') }}" method="GET" data-stay-form
    {{ $attributes->class([
        'grid gap-3 rounded-[1.75rem] p-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_0.7fr_0.7fr_auto] lg:items-end',
        'border border-white/15 bg-white/10 shadow-2xl shadow-black/40 backdrop-blur-xl' => $glass,
        'card' => ! $glass,
    ]) }}>
    @php($labelClass = $glass ? 'field-label !text-silver-300' : 'field-label')
    @php($fieldClass = $glass ? 'field !border-white/10 !bg-white/95 !text-silver-950' : 'field')
    <label class="block px-1">
        <span class="{{ $labelClass }}">Check-in</span>
        <input type="date" name="check_in" value="{{ $checkIn ?? today()->toDateString() }}" min="{{ today()->toDateString() }}" class="{{ $fieldClass }}" required />
    </label>
    <label class="block px-1">
        <span class="{{ $labelClass }}">Check-out</span>
        <input type="date" name="check_out" value="{{ $checkOut ?? today()->addDay()->toDateString() }}" min="{{ today()->addDay()->toDateString() }}" class="{{ $fieldClass }}" required />
    </label>
    <label class="block px-1">
        <span class="{{ $labelClass }}">Adults</span>
        <select name="adults" class="{{ $fieldClass }}">
            @foreach (range(1, 6) as $n)
                <option value="{{ $n }}" @selected((int) $adults === $n)>{{ $n }}</option>
            @endforeach
        </select>
    </label>
    <label class="block px-1">
        <span class="{{ $labelClass }}">Children</span>
        <select name="children" class="{{ $fieldClass }}">
            @foreach (range(0, 4) as $n)
                <option value="{{ $n }}" @selected((int) $children === $n)>{{ $n }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="btn-primary h-[46px] sm:col-span-2 lg:col-span-1">
        <x-icon name="search" class="size-4" /> Check availability
    </button>
</form>
