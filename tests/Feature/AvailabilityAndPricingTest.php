<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\SeasonalRate;
use App\Services\Availability;
use App\Services\RoomPricing;
use Carbon\CarbonImmutable;

function stayDates(int $from, int $to): array
{
    return [CarbonImmutable::today()->addDays($from), CarbonImmutable::today()->addDays($to)];
}

beforeEach(function () {
    $this->type = RoomType::factory()->create(['price' => 50000]);
    $this->room = Room::factory()->for($this->type)->create(['number' => '101']);
});

it('treats a room as taken when a stay shares a night with a booking', function () {
    Booking::factory()->for($this->room)->between(today()->addDays(5)->toDateString(), today()->addDays(8)->toDateString())->create();

    [$in, $out] = stayDates(7, 9);

    expect(app(Availability::class)->freeCount($this->type, $in, $out))->toBe(0);
});

it('frees the room on the check-out day for the next guest', function () {
    Booking::factory()->for($this->room)->between(today()->addDays(5)->toDateString(), today()->addDays(8)->toDateString())->create();

    [$in, $out] = stayDates(8, 10);

    expect(app(Availability::class)->freeCount($this->type, $in, $out))->toBe(1);
});

it('ignores cancelled and checked-out bookings', function (BookingStatus $status) {
    Booking::factory()->for($this->room)->status($status)->between(today()->addDays(5)->toDateString(), today()->addDays(8)->toDateString())->create();

    [$in, $out] = stayDates(5, 8);

    expect(app(Availability::class)->freeCount($this->type, $in, $out))->toBe(1);
})->with([BookingStatus::Cancelled, BookingStatus::CheckedOut]);

it('skips rooms that are out of service', function () {
    $this->room->update(['is_available' => false]);

    [$in, $out] = stayDates(1, 2);

    expect(app(Availability::class)->freeCount($this->type, $in, $out))->toBe(0);
});

it('prices each night and applies seasonal rates', function () {
    SeasonalRate::query()->create([
        'name' => 'Festive', 'room_type_id' => null, 'percent' => 20,
        'starts_on' => today()->addDays(2)->toDateString(), 'ends_on' => today()->addDays(2)->toDateString(),
    ]);

    [$in, $out] = stayDates(1, 4);
    $quote = app(RoomPricing::class)->quote($this->type, $in, $out);

    expect($quote['nights'])->toBe(3)
        ->and($quote['total'])->toBe(50000 + 60000 + 50000)
        ->and($quote['nightly'][1]['season'])->toBe('Festive');
});

it('lets a season for one room type beat a season for every room', function () {
    $dates = ['starts_on' => today()->toDateString(), 'ends_on' => today()->addDays(9)->toDateString()];
    SeasonalRate::query()->create(['name' => 'All rooms', 'room_type_id' => null, 'percent' => 50, ...$dates]);
    SeasonalRate::query()->create(['name' => 'Deal', 'room_type_id' => $this->type->id, 'percent' => -10, ...$dates]);

    [$in, $out] = stayDates(1, 2);

    expect(app(RoomPricing::class)->quote($this->type, $in, $out)['total'])->toBe(45000);
});
