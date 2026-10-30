<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property string $reference
 * @property int $room_type_id
 * @property int|null $room_id
 * @property BookingStatus $status
 * @property CarbonImmutable $check_in
 * @property CarbonImmutable $check_out
 * @property int $nights
 * @property int $adults
 * @property int $children
 * @property int $total
 * @property string $guest_name
 * @property string $email
 * @property string $phone
 * @property string|null $arrival_time
 * @property string|null $special_requests
 * @property string|null $admin_notes
 * @property string|null $ip_address
 * @property CarbonImmutable|null $confirmed_at
 * @property int|null $confirmed_by
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $checked_in_at
 * @property CarbonImmutable|null $checked_out_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RoomType $roomType
 * @property-read Room|null $room
 * @property-read User|null $confirmedBy
 */
#[Fillable([
    'reference', 'room_type_id', 'room_id', 'status', 'check_in', 'check_out', 'nights', 'adults', 'children', 'total',
    'guest_name', 'email', 'phone', 'arrival_time', 'special_requests', 'admin_notes', 'ip_address',
    'confirmed_at', 'confirmed_by', 'cancelled_at', 'checked_in_at', 'checked_out_at',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * Letters and digits that can't be mixed up when read over the phone (no 0/O, 1/I/L).
     */
    private const string REFERENCE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'check_in' => 'date',
            'check_out' => 'date',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < 6; $i++) {
                $code .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
            }

            $reference = 'MZW-'.$code;
        } while (static::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /**
     * @return BelongsTo<RoomType, $this>
     */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * The staff member who confirmed the booking.
     *
     * @return BelongsTo<User, $this>
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Bookings that keep their room taken and share at least one night with the given stay.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonImmutable $checkIn, CarbonImmutable $checkOut): void
    {
        $query->whereIn('status', BookingStatus::holding())
            ->whereDate('check_in', '<', $checkOut->toDateString())
            ->whereDate('check_out', '>', $checkIn->toDateString());
    }

    public function guests(): int
    {
        return $this->adults + $this->children;
    }

    /**
     * The guest's private link to their confirmation page.
     */
    public function confirmationUrl(): string
    {
        return URL::signedRoute('booking.show', $this);
    }

    public function pdfUrl(): string
    {
        return URL::signedRoute('booking.pdf', $this);
    }
}
