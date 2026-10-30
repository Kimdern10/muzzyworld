<?php

namespace Database\Factories;

use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RoomType>
 */
class RoomTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->lastName().' '.fake()->randomElement(['Room', 'Suite', 'Studio']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'tagline' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'price' => 50000,
            'max_adults' => 2,
            'max_children' => 1,
            'bed' => 'King bed',
            'size_sqm' => 30,
            'amenities' => ['Free Wi-Fi', 'Air conditioning', 'Smart TV'],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
