<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\ResultSheet;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ResultSheet>
 */
class ResultSheetFactory extends Factory
{
    protected $model = ResultSheet::class;

    public function definition(): array
    {
        return [
            'school_class_id' => SchoolClass::factory(),
            'subject_id' => Subject::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'term_id' => fn (array $attributes) => Term::factory()
                ->create(['academic_session_id' => $attributes['academic_session_id']])->id,
            'teacher_id' => User::factory(),
            'status' => ResultSheet::STATUS_DRAFT,
            'total_obtainable' => 100,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ResultSheet::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ResultSheet::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);
    }
}
