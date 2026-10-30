<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Raises (or, with a negative percent, lowers) the nightly price between two dates,
 * for one room type or, when room_type_id is empty, for every room type.
 *
 * @property int $id
 * @property int|null $room_type_id
 * @property string $name
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property int $percent
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RoomType|null $roomType
 */
#[Fillable(['room_type_id', 'name', 'starts_on', 'ends_on', 'percent'])]
class SeasonalRate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'percent' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<RoomType, $this>
     */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function covers(CarbonImmutable $night): bool
    {
        return $night->betweenIncluded($this->starts_on->copy()->startOfDay(), $this->ends_on->copy()->endOfDay());
    }
}
