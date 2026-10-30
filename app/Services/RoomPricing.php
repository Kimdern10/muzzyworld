<?php

namespace App\Services;

use App\Models\RoomType;
use App\Models\SeasonalRate;
use Carbon\CarbonImmutable;

/**
 * Works out the price of a stay night by night, applying seasonal rates.
 * When two seasons cover the same night, the one for the specific room type wins,
 * then the largest change.
 */
class RoomPricing
{
    /**
     * @return array{nights: int, total: int, nightly: list<array{date: CarbonImmutable, price: int, season: string|null}>}
     */
    public function quote(RoomType $roomType, CarbonImmutable $checkIn, CarbonImmutable $checkOut): array
    {
        $checkIn = $checkIn->copy()->startOfDay();
        $checkOut = $checkOut->copy()->startOfDay();

        $seasons = SeasonalRate::query()
            ->where(fn ($query) => $query->whereNull('room_type_id')->orWhere('room_type_id', $roomType->id))
            ->whereDate('starts_on', '<', $checkOut->toDateString())
            ->whereDate('ends_on', '>=', $checkIn->toDateString())
            ->get()
            ->sortByDesc(fn (SeasonalRate $rate): array => [$rate->room_type_id !== null, abs($rate->percent)])
            ->values();

        $nightly = [];

        for ($night = $checkIn; $night->lt($checkOut); $night = $night->addDay()) {
            $season = $seasons->first(fn (SeasonalRate $rate): bool => $rate->covers($night));
            $price = $season ? (int) round($roomType->price * (100 + $season->percent) / 100, -2) : $roomType->price;

            $nightly[] = ['date' => $night, 'price' => max(0, $price), 'season' => $season?->name];
        }

        return [
            'nights' => count($nightly),
            'total' => array_sum(array_column($nightly, 'price')),
            'nightly' => $nightly,
        ];
    }
}
