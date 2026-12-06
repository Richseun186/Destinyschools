<?php

use App\Models\AcademicSession;
use App\Models\AssessmentComponent;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectResult;
use App\Models\Term;
use App\Models\TermResult;
use App\Services\ResultComputationService;
use Database\Seeders\AssessmentComponentSeeder;
use Database\Seeders\GradingScaleSeeder;

/**
 * Create an active student placed in the given class.
 */
function rcmStudent(SchoolClass $class): Student
{
    return Student::factory()->create([
        'school_class_id' => $class->id,
        'status' => Student::STATUS_ACTIVE,
    ]);
}

/**
 * Record one score per seeded assessment component for a student.
 *
 * @param  array<int, int|float>  $marks  marks matching component order (CA1, CA2, Exam)
 */
function rcmScore(Student $student, SchoolClass $class, AcademicSession $session, Term $term, Subject $subject, array $marks): void
{
    $components = AssessmentComponent::query()->ordered()->get();

    foreach ($components as $index => $component) {
        Score::query()->create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'school_class_id' => $class->id,
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'assessment_component_id' => $component->id,
            'score' => $marks[$index] ?? 0,
            'max_score' => $component->max_score,
        ]);
    }
}

beforeEach(function () {
    $this->seed([GradingScaleSeeder::class, AssessmentComponentSeeder::class]);

    $this->session = AcademicSession::factory()->current()->create();
    $this->term = Term::factory()->current()->create([
        'academic_session_id' => $this->session->id,
        'name' => 'First Term',
        'sequence' => 1,
    ]);
    $this->class = SchoolClass::factory()->create(['name' => 'COMP 1', 'section' => 'A']);
    $this->subject = Subject::factory()->create();

    ClassSubject::factory()->create([
        'school_class_id' => $this->class->id,
        'subject_id' => $this->subject->id,
    ]);

    $this->service = app(ResultComputationService::class);
});

it('computes subject totals, grades and class positions', function () {
    $a = rcmStudent($this->class);
    $b = rcmStudent($this->class);
    $c = rcmStudent($this->class);

    rcmScore($a, $this->class, $this->session, $this->term, $this->subject, [20, 20, 60]); // 100 => A
    rcmScore($b, $this->class, $this->session, $this->term, $this->subject, [15, 15, 45]); // 75  => A
    rcmScore($c, $this->class, $this->session, $this->term, $this->subject, [10, 10, 30]); // 50  => C

    $this->service->computeClassResults($this->class->id, $this->session->id, $this->term->id);

    $subjectA = SubjectResult::query()->where('student_id', $a->id)->firstOrFail();

    expect((float) $subjectA->total_score)->toBe(100.0)
        ->and((float) $subjectA->obtainable)->toBe(100.0)
        ->and($subjectA->grade)->toBe('A')
        ->and($subjectA->subject_position)->toBe(1);

    $subjectC = SubjectResult::query()->where('student_id', $c->id)->firstOrFail();
    expect($subjectC->grade)->toBe('C')
        ->and($subjectC->subject_position)->toBe(3);

    $terms = TermResult::query()->where('term_id', $this->term->id)->get()->keyBy('student_id');

    expect($terms[$a->id]->class_position)->toBe(1)
        ->and($terms[$b->id]->class_position)->toBe(2)
        ->and($terms[$c->id]->class_position)->toBe(3)
        ->and($terms[$a->id]->class_size)->toBe(3)
        ->and((float) $terms[$a->id]->average)->toBe(100.0)
        ->and((float) $terms[$b->id]->average)->toBe(75.0)
        ->and($terms[$a->id]->grade)->toBe('A');
});

it('shares a position for tied totals using competition ranking', function () {
    $a = rcmStudent($this->class);
    $b = rcmStudent($this->class);
    $c = rcmStudent($this->class);

    rcmScore($a, $this->class, $this->session, $this->term, $this->subject, [20, 20, 60]); // 100
    rcmScore($b, $this->class, $this->session, $this->term, $this->subject, [15, 15, 45]); // 75
    rcmScore($c, $this->class, $this->session, $this->term, $this->subject, [15, 15, 45]); // 75 (tie)

    $this->service->computeClassResults($this->class->id, $this->session->id, $this->term->id);

    $terms = TermResult::query()->where('term_id', $this->term->id)->get()->keyBy('student_id');

    expect($terms[$a->id]->class_position)->toBe(1)
        ->and($terms[$b->id]->class_position)->toBe(2)
        ->and($terms[$c->id]->class_position)->toBe(2)
        ->and($terms[$b->id]->class_size)->toBe(3);
});

it('marks subjects with no recorded scores as not offered', function () {
    $a = rcmStudent($this->class);
    $b = rcmStudent($this->class);

    rcmScore($a, $this->class, $this->session, $this->term, $this->subject, [20, 20, 60]);

    $this->service->computeClassResults($this->class->id, $this->session->id, $this->term->id);

    $rowB = SubjectResult::query()->where('student_id', $b->id)->firstOrFail();

    expect($rowB->is_offered)->toBeFalse()
        ->and($rowB->subject_position)->toBeNull()
        ->and((float) $rowB->total_score)->toBe(0.0);

    $termB = TermResult::query()->where('student_id', $b->id)->firstOrFail();

    expect($termB->subjects_offered)->toBe(0)
        ->and($termB->class_position)->toBeNull()
        ->and($termB->class_size)->toBe(1);
});

it('summarises a student across every term of a session', function () {
    $student = rcmStudent($this->class);

    rcmScore($student, $this->class, $this->session, $this->term, $this->subject, [20, 20, 60]); // term 1
    $this->service->computeClassResults($this->class->id, $this->session->id, $this->term->id);

    $second = Term::factory()->current()->create([
        'academic_session_id' => $this->session->id,
        'name' => 'Second Term',
        'sequence' => 2,
    ]);
    rcmScore($student, $this->class, $this->session, $second, $this->subject, [10, 10, 30]); // term 2
    $this->service->computeClassResults($this->class->id, $this->session->id, $second->id);

    $summary = $this->service->annualSummary($student, $this->session);

    expect($summary['terms_count'])->toBe(2)
        ->and(round($summary['total_score'], 2))->toBe(150.0)
        ->and(round($summary['total_obtainable'], 2))->toBe(200.0)
        ->and($summary['average'])->toBe(75.0)
        ->and($summary['grade'])->toBe('A');
});
