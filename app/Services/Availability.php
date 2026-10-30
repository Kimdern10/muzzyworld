<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds rooms that are open for every night of a stay. A room is taken by any
 * pending, confirmed or checked-in booking that shares a night with the stay
 * (the check-out day itself is free for the next guest).
 */
class Availability
{
    /**
     * @return Collection<int, Room>
     */
    public function freeRooms(RoomType $roomType, CarbonImmutable $checkIn, CarbonImmutable $checkOut, ?int $ignoreBookingId = null, bool $lock = false): Collection
    {
        $query = Room::query()
            ->where('room_type_id', $roomType->id)
            ->where('is_available', true)
            ->whereDoesntHave('bookings', function ($bookings) use ($checkIn, $checkOut, $ignoreBookingId): void {
                $bookings->overlapping($checkIn, $checkOut)
                    ->when($ignoreBookingId, fn ($query) => $query->whereKeyNot($ignoreBookingId));
            })
            ->orderBy('number');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function freeCount(RoomType $roomType, CarbonImmutable $checkIn, CarbonImmutable $checkOut): int
    {
        return $this->freeRooms($roomType, $checkIn, $checkOut)->count();
    }

    public function roomIsFree(Room $room, CarbonImmutable $checkIn, CarbonImmutable $checkOut, ?int $ignoreBookingId = null): bool
    {
        return $room->is_available && ! Booking::query()
            ->where('room_id', $room->id)
            ->overlapping($checkIn, $checkOut)
            ->when($ignoreBookingId, fn ($query) => $query->whereKeyNot($ignoreBookingId))
            ->exists();
    }
}
