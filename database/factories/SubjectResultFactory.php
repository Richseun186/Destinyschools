<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectResult;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SubjectResult>
 */
class SubjectResultFactory extends Factory
{
    protected $model = SubjectResult::class;

    public function definition(): array
    {
        $total = fake()->numberBetween(0, 100);

        return [
            'student_id' => Student::factory(),
            'subject_id' => Subject::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'term_id' => fn (array $attributes) => Term::factory()
                ->create(['academic_session_id' => $attributes['academic_session_id']])->id,
            'school_class_id' => fn (array $attributes) => Student::find($attributes['student_id'])?->school_class_id,
            'total_score' => $total,
            'obtainable' => 100,
            'grade' => fake()->randomElement(['A', 'B', 'C', 'D', 'E', 'F']),
            'grade_point' => fake()->randomFloat(2, 0, 5),
            'subject_position' => fake()->numberBetween(1, 40),
            'is_offered' => true,
        ];
    }
}
