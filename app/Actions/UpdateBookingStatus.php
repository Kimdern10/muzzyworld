<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Mail\BookingStatusUpdated;
use App\Models\Booking;
use App\Models\User;
use App\Services\Availability;
use App\Support\Mailer;
use Illuminate\Validation\ValidationException;

/**
 * Moves a booking through its life: confirm, check in, check out or cancel.
 * The guest is emailed when their booking is confirmed or cancelled.
 */
class UpdateBookingStatus
{
    /**
     * The statuses each status may move to.
     *
     * @var array<string, list<BookingStatus>>
     */
    private const array ALLOWED = [
        'pending' => [BookingStatus::Confirmed, BookingStatus::Cancelled],
        'confirmed' => [BookingStatus::CheckedIn, BookingStatus::Cancelled],
        'checked_in' => [BookingStatus::CheckedOut],
        'checked_out' => [],
        'cancelled' => [BookingStatus::Pending],
    ];

    public function __construct(private Availability $availability) {}

    public static function canMove(Booking $booking, BookingStatus $to): bool
    {
        return in_array($to, self::ALLOWED[$booking->status->value], true);
    }

    public function handle(Booking $booking, BookingStatus $to, bool $notifyGuest = true, ?User $by = null): Booking
    {
        if (! self::canMove($booking, $to)) {
            throw ValidationException::withMessages([
                'status' => "A booking that is \"{$booking->status->label()}\" can't be changed to \"{$to->label()}\".",
            ]);
        }

        // Re-opening a cancelled booking needs its room (or another of the same type) to still be free.
        if ($to === BookingStatus::Pending) {
            $room = $booking->room && $this->availability->roomIsFree($booking->room, $booking->check_in, $booking->check_out, $booking->id)
                ? $booking->room
                : $this->availability->freeRooms($booking->roomType, $booking->check_in, $booking->check_out, $booking->id)->first();

            if (! $room) {
                throw ValidationException::withMessages(['status' => 'No room of this type is free for these dates any more.']);
            }

            $booking->room_id = $room->id;
        }

        $booking->status = $to;

        if ($to === BookingStatus::Confirmed) {
            $booking->confirmed_by = $by?->id;
        }

        match ($to) {
            BookingStatus::Confirmed => $booking->confirmed_at = now(),
            BookingStatus::CheckedIn => $booking->checked_in_at = now(),
            BookingStatus::CheckedOut => $booking->checked_out_at = now(),
            BookingStatus::Cancelled => $booking->cancelled_at = now(),
            BookingStatus::Pending => $booking->cancelled_at = null,
        };

        $booking->save();

        if ($notifyGuest && in_array($to, [BookingStatus::Confirmed, BookingStatus::Cancelled], true)) {
            Mailer::send($booking->email, new BookingStatusUpdated($booking->load('roomType', 'room')));
        }

        return $booking;
    }
}
