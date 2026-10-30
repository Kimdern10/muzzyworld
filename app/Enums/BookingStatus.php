<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case Cancelled = 'cancelled';

    /**
     * The statuses that keep a room taken for the booked nights.
     *
     * @return list<self>
     */
    public static function holding(): array
    {
        return [self::Pending, self::Confirmed, self::CheckedIn];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting confirmation',
            self::Confirmed => 'Confirmed',
            self::CheckedIn => 'Checked in',
            self::CheckedOut => 'Checked out',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * The Flux badge colour used in the admin.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Confirmed => 'green',
            self::CheckedIn => 'sky',
            self::CheckedOut => 'zinc',
            self::Cancelled => 'red',
        };
    }

    /**
     * Whether the guest may still cancel online from "Manage my booking".
     */
    public function guestCanCancel(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed], true);
    }
}
