<?php

namespace App\Models;

use App\Support\Media;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $icon
 * @property string $summary
 * @property string|null $description
 * @property string|null $hours
 * @property string|null $image_path
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'slug', 'icon', 'summary', 'description', 'hours', 'image_path', 'is_active', 'sort_order'])]
class Facility extends Model
{
    /**
     * Icons the admin can pick from (Heroicon names that Flux can show too).
     *
     * @var array<string, string>
     */
    public const array ICONS = [
        'cake' => 'Restaurant',
        'beaker' => 'Bar',
        'musical-note' => 'Nightclub / music',
        'scissors' => 'Spa / barbing salon',
        'computer-desktop' => 'Cyber café',
        'sun' => 'Outdoor',
        'bolt' => 'Gym',
        'building-library' => 'Event hall',
        'wifi' => 'Wi-Fi',
        'truck' => 'Parking',
        'shield-check' => 'Security',
        'sparkles' => 'Other',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Facility>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(bool $small = false): ?string
    {
        return Media::url($this->image_path, $small);
    }
}
