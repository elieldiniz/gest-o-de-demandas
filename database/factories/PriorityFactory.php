<?php

namespace Database\Factories;

use App\Models\Priority;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Priority>
 */
class PriorityFactory extends Factory
{
    protected $model = Priority::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'color_bg' => '#F1F5F9',
            'color_fg' => '#475569',
            'color_dot' => '#94A3B8',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
