<?php

namespace App\Models;

use App\Support\Media;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $path
 * @property string|null $caption
 * @property string $category
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['path', 'caption', 'category', 'sort_order'])]
class GalleryImage extends Model
{
    /**
     * @var list<string>
     */
    public const array CATEGORIES = ['Hotel', 'Rooms', 'Dining', 'Nightlife', 'Gym & spa', 'Events'];

    public function url(bool $small = false): ?string
    {
        return Media::url($this->path, $small);
    }
}
