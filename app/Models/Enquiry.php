<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A message from the contact form ("contact") or the event hall form ("event").
 *
 * @property int $id
 * @property string $type
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $subject
 * @property string $message
 * @property string|null $event_type
 * @property CarbonImmutable|null $event_date
 * @property int|null $guests
 * @property string|null $ip_address
 * @property CarbonImmutable|null $read_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['type', 'name', 'email', 'phone', 'subject', 'message', 'event_type', 'event_date', 'guests', 'ip_address', 'read_at'])]
class Enquiry extends Model
{
    /**
     * @var list<string>
     */
    public const array EVENT_TYPES = ['Wedding reception', 'Conference / seminar', 'Birthday or party', 'Corporate retreat', 'Church or community event', 'Other'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'read_at' => 'datetime',
            'guests' => 'integer',
        ];
    }
}
