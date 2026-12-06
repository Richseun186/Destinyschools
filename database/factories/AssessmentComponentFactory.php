<?php

namespace Database\Factories;

use App\Models\AssessmentComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AssessmentComponent>
 */
class AssessmentComponentFactory extends Factory
{
    protected $model = AssessmentComponent::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['CA1', 'CA2', 'Assignment', 'Project', 'Mid-Term', 'Exam']),
            'max_score' => fake()->randomElement([20, 30, 40, 60, 70]),
            'sort_order' => fake()->numberBetween(1, 6),
            'is_exam' => false,
        ];
    }
}
