<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentPromotion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StudentPromotion>
 */
class StudentPromotionFactory extends Factory
{
    protected $model = StudentPromotion::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'from_class_id' => fn (array $attributes) => Student::find($attributes['student_id'])?->school_class_id,
            'to_class_id' => SchoolClass::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'promoted_by' => User::factory(),
            'promoted_at' => now(),
        ];
    }
}
