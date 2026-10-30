<?php

namespace App\Models;

use App\Support\Media;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $room_type_id
 * @property string $path
 * @property string|null $caption
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['room_type_id', 'path', 'caption', 'sort_order'])]
class RoomPhoto extends Model
{
    /**
     * @return BelongsTo<RoomType, $this>
     */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function url(bool $small = false): ?string
    {
        return Media::url($this->path, $small);
    }
}
