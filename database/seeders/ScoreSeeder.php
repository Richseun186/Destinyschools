<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AssessmentComponent;
use App\Models\ClassSubject;
use App\Models\Score;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Database\Seeder;

class ScoreSeeder extends Seeder
{
    public function run(): void
    {
        $session = AcademicSession::query()->current()->first()
            ?? AcademicSession::query()->first();
        $term = Term::query()->current()->first()
            ?? Term::query()->first();
        $components = AssessmentComponent::query()->ordered()->get();

        if (! $session || ! $term || $components->isEmpty()) {
            return;
        }

        Student::query()->whereNotNull('school_class_id')->get()->each(function (Student $student) use ($session, $term, $components) {
            $classSubjects = ClassSubject::query()
                ->where('school_class_id', $student->school_class_id)
                ->get();

            foreach ($classSubjects as $classSubject) {
                foreach ($components as $component) {
                    Score::query()->updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'subject_id' => $classSubject->subject_id,
                            'term_id' => $term->id,
                            'assessment_component_id' => $component->id,
                        ],
                        [
                            'school_class_id' => $student->school_class_id,
                            'academic_session_id' => $session->id,
                            'score' => fake()->randomFloat(2, 0, (float) $component->max_score),
                            'max_score' => $component->max_score,
                        ],
                    );
                }
            }
        });
    }
}
