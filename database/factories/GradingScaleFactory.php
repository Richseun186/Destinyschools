<?php

namespace Database\Factories;

use App\Models\GradingScale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GradingScale>
 */
class GradingScaleFactory extends Factory
{
    protected $model = GradingScale::class;

    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'min_score' => fake()->numberBetween(0, 60),
            'max_score' => fake()->numberBetween(61, 100),
            'grade' => fake()->randomElement(['A', 'B', 'C', 'D', 'E', 'F']),
            'remark' => fake()->sentence(2),
            'grade_point' => fake()->randomFloat(2, 0, 5),
        ];
    }
}
