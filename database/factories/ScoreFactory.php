<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\AssessmentComponent;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Score>
 */
class ScoreFactory extends Factory
{
    protected $model = Score::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'subject_id' => Subject::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'term_id' => fn (array $attributes) => Term::factory()
                ->create(['academic_session_id' => $attributes['academic_session_id']])->id,
            'assessment_component_id' => AssessmentComponent::factory(),
            'score' => fake()->numberBetween(0, 100),
            'max_score' => 100,
            'school_class_id' => fn (array $attributes) => Student::find($attributes['student_id'])?->school_class_id,
        ];
    }
}
