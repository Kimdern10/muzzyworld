<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Mail\BookingRequested;
use App\Mail\NewBookingAlert;
use App\Models\Booking;
use App\Models\RoomType;
use App\Models\Setting;
use App\Services\Availability;
use App\Services\RoomPricing;
use App\Support\Mailer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves a guest's booking request and holds a free room for it, so the same
 * room can never be given to two guests for the same night.
 */
class CreateBooking
{
    public function __construct(private Availability $availability, private RoomPricing $pricing) {}

    /**
     * @param  array{check_in: string, check_out: string, adults: int, children: int, guest_name: string, email: string, phone: string, arrival_time?: string|null, special_requests?: string|null, ip_address?: string|null}  $data
     */
    public function handle(RoomType $roomType, array $data): Booking
    {
        $checkIn = CarbonImmutable::parse($data['check_in'])->startOfDay();
        $checkOut = CarbonImmutable::parse($data['check_out'])->startOfDay();

        $booking = DB::transaction(function () use ($roomType, $data, $checkIn, $checkOut): Booking {
            // Lock the free rooms so two guests booking at the same moment can't take the same one.
            $room = $this->availability->freeRooms($roomType, $checkIn, $checkOut, lock: true)->first();

            if (! $room) {
                throw ValidationException::withMessages([
                    'check_in' => "Sorry, the {$roomType->name} has just been fully booked for those dates. Please try other dates or another room.",
                ]);
            }

            $quote = $this->pricing->quote($roomType, $checkIn, $checkOut);

            return Booking::query()->create([
                'reference' => Booking::newReference(),
                'room_type_id' => $roomType->id,
                'room_id' => $room->id,
                'status' => BookingStatus::Pending,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $quote['nights'],
                'adults' => $data['adults'],
                'children' => $data['children'],
                'total' => $quote['total'],
                'guest_name' => $data['guest_name'],
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'arrival_time' => $data['arrival_time'] ?? null,
                'special_requests' => $data['special_requests'] ?? null,
                'ip_address' => $data['ip_address'] ?? null,
            ]);
        });

        $booking->load('roomType', 'room');

        Mailer::send($booking->email, new BookingRequested($booking));
        Mailer::send(Setting::get('notification_email'), new NewBookingAlert($booking));

        return $booking;
    }
}
