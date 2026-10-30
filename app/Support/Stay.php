<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Throwable;

/**
 * The dates and guests a visitor searched for, read from the query string.
 * Bad or past dates are ignored rather than shown as errors, since they
 * usually come from an old link.
 */
final readonly class Stay
{
    public const int MAX_NIGHTS = 30;

    public function __construct(
        public CarbonImmutable $checkIn,
        public CarbonImmutable $checkOut,
        public int $adults = 2,
        public int $children = 0,
    ) {}

    public static function fromRequest(Request $request): ?self
    {
        return self::make($request->query('check_in'), $request->query('check_out'), (int) $request->query('adults', '2'), (int) $request->query('children', '0'));
    }

    public static function make(mixed $checkIn, mixed $checkOut, int $adults = 2, int $children = 0): ?self
    {
        if (! is_string($checkIn) || ! is_string($checkOut)) {
            return null;
        }

        try {
            $in = CarbonImmutable::createFromFormat('!Y-m-d', $checkIn);
            $out = CarbonImmutable::createFromFormat('!Y-m-d', $checkOut);
        } catch (Throwable) {
            return null;
        }

        if (! $in || ! $out || $in->lt(today()) || $out->lte($in) || $in->diffInDays($out) > self::MAX_NIGHTS) {
            return null;
        }

        return new self($in, $out, max(1, min($adults, 10)), max(0, min($children, 10)));
    }

    public function nights(): int
    {
        return (int) $this->checkIn->diffInDays($this->checkOut);
    }

    public function guests(): int
    {
        return $this->adults + $this->children;
    }

    /**
     * @return array{check_in: string, check_out: string, adults: int, children: int}
     */
    public function query(): array
    {
        return [
            'check_in' => $this->checkIn->toDateString(),
            'check_out' => $this->checkOut->toDateString(),
            'adults' => $this->adults,
            'children' => $this->children,
        ];
    }
}
