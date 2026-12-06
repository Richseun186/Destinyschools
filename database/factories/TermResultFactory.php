<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\Term;
use App\Models\TermResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TermResult>
 */
class TermResultFactory extends Factory
{
    protected $model = TermResult::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'term_id' => fn (array $attributes) => Term::factory()
                ->create(['academic_session_id' => $attributes['academic_session_id']])->id,
            'school_class_id' => fn (array $attributes) => Student::find($attributes['student_id'])?->school_class_id,
            'subjects_offered' => 9,
            'total_score' => fake()->numberBetween(300, 900),
            'total_obtainable' => 900,
            'average' => fake()->randomFloat(2, 30, 95),
            'grade' => fake()->randomElement(['A', 'B', 'C', 'D', 'E', 'F']),
            'grade_point' => fake()->randomFloat(2, 0, 5),
            'class_position' => fake()->numberBetween(1, 60),
            'class_size' => 60,
            'status' => TermResult::STATUS_DRAFT,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TermResult::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }
}
