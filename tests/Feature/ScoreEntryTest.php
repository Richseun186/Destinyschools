<?php

use App\Exceptions\ResultsLockedException;
use App\Models\AcademicSession;
use App\Models\AssessmentComponent;
use App\Models\ClassSubject;
use App\Models\ResultSheet;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\ScoreEntryService;
use Database\Seeders\AssessmentComponentSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, AssessmentComponentSeeder::class]);

    $this->teacher = User::factory()->teacher()->create();
    $this->session = AcademicSession::factory()->current()->create();
    $this->term = Term::factory()->current()->create([
        'academic_session_id' => $this->session->id,
        'name' => 'First Term',
        'sequence' => 1,
    ]);
    $this->class = SchoolClass::factory()->create(['name' => 'ENTRY 1', 'section' => 'A']);
    $this->subject = Subject::factory()->create();

    ClassSubject::factory()->create([
        'school_class_id' => $this->class->id,
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
    ]);

    $this->students = Student::factory()->count(2)->create([
        'school_class_id' => $this->class->id,
        'status' => Student::STATUS_ACTIVE,
    ]);

    $this->components = AssessmentComponent::query()->ordered()->get()->keyBy('name');
    $this->service = app(ScoreEntryService::class);
    $this->sheet = $this->service->ensureSheet(
        $this->class->id,
        $this->subject->id,
        $this->session->id,
        $this->term->id,
        $this->teacher->id,
    );
});

it('stores a valid bulk score grid and records total obtainable', function () {
    $student = $this->students->first();

    $grid = [
        $student->id => [
            $this->components['CA1']->id => 18,
            $this->components['CA2']->id => 17,
            $this->components['Exam']->id => 55,
        ],
    ];

    $count = $this->service->store($this->sheet, $grid, $this->teacher);

    expect($count)->toBe(3)
        ->and((float) $this->sheet->refresh()->total_obtainable)->toBe(100.0)
        ->and($student->scores()->count())->toBe(3)
        ->and((float) $student->scores()->where('assessment_component_id', $this->components['CA1']->id)->value('score'))->toBe(18.0);
});

it('rejects a score above the component maximum', function () {
    $student = $this->students->first();

    $grid = [
        $student->id => [
            $this->components['CA1']->id => 25, // CA1 max is 20
        ],
    ];

    expect(fn () => $this->service->store($this->sheet, $grid, $this->teacher))
        ->toThrow(ValidationException::class);

    expect($student->scores()->count())->toBe(0);
});

it('ignores scores submitted for students outside the class', function () {
    $otherClass = SchoolClass::factory()->create(['name' => 'ENTRY 2', 'section' => 'B']);
    $outsider = Student::factory()->create([
        'school_class_id' => $otherClass->id,
        'status' => Student::STATUS_ACTIVE,
    ]);

    $grid = [
        $outsider->id => [
            $this->components['CA1']->id => 10,
        ],
    ];

    $count = $this->service->store($this->sheet, $grid, $this->teacher);

    expect($count)->toBe(0)
        ->and($outsider->scores()->count())->toBe(0);
});

it('refuses to store scores on a published (locked) sheet', function () {
    $this->sheet->update(['status' => ResultSheet::STATUS_PUBLISHED]);
    $student = $this->students->first();

    $grid = [$student->id => [$this->components['CA1']->id => 10]];

    expect(fn () => $this->service->store($this->sheet->refresh(), $grid, $this->teacher))
        ->toThrow(ResultsLockedException::class);
});
