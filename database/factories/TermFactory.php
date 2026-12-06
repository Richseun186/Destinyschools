<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Term>
 */
class TermFactory extends Factory
{
    protected $model = Term::class;

    public function definition(): array
    {
        $sequence = fake()->numberBetween(1, 3);

        return [
            'academic_session_id' => AcademicSession::factory(),
            'name' => ['First Term', 'Second Term', 'Third Term'][$sequence - 1],
            'sequence' => $sequence,
            'start_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'end_date' => fake()->dateTimeBetween('now', '+6 months'),
            'is_current' => false,
        ];
    }

    public function current(): static
    {
        return $this->state(fn (array $attributes) => ['is_current' => true]);
    }
}
