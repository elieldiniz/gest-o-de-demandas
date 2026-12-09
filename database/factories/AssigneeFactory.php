<?php

namespace Database\Factories;

use App\Models\Assignee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignee>
 */
class AssigneeFactory extends Factory
{
    protected $model = Assignee::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->name()];
    }
}
