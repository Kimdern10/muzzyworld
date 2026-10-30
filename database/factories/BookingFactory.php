<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $checkIn = now()->addDays(fake()->numberBetween(3, 30))->startOfDay();
        $nights = fake()->numberBetween(1, 4);

        return [
            'reference' => Booking::newReference(),
            'room_id' => Room::factory(),
            'room_type_id' => fn (array $attributes) => Room::query()->whereKey($attributes['room_id'])->value('room_type_id'),
            'status' => BookingStatus::Pending,
            'check_in' => $checkIn,
            'check_out' => $checkIn->copy()->addDays($nights),
            'nights' => $nights,
            'adults' => 2,
            'children' => 0,
            'total' => 50000 * $nights,
            'guest_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '0803'.fake()->numerify('#######'),
        ];
    }

    public function status(BookingStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function between(string $checkIn, string $checkOut): static
    {
        return $this->state(fn () => [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'nights' => (int) now()->parse($checkIn)->diffInDays($checkOut),
        ]);
    }
}
