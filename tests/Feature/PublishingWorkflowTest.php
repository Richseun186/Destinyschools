<?php

use App\Exceptions\InvalidResultTransitionException;
use App\Models\AcademicSession;
use App\Models\AssessmentComponent;
use App\Models\ClassSubject;
use App\Models\ResultSheet;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectResult;
use App\Models\Term;
use App\Models\TermResult;
use App\Models\User;
use App\Services\PublishingService;
use App\Services\ScoreEntryService;
use Database\Seeders\AssessmentComponentSeeder;
use Database\Seeders\GradingScaleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed([
        RolePermissionSeeder::class,
        GradingScaleSeeder::class,
        AssessmentComponentSeeder::class,
    ]);

    $this->admin = User::factory()->admin()->create();
    $this->teacher = User::factory()->teacher()->create();
    $this->session = AcademicSession::factory()->current()->create();
    $this->term = Term::factory()->current()->create([
        'academic_session_id' => $this->session->id,
    ]);
    $this->class = SchoolClass::factory()->create();
    $this->subject = Subject::factory()->create();

    ClassSubject::factory()->create([
        'school_class_id' => $this->class->id,
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacher->id,
    ]);

    $this->student = Student::factory()->create([
        'school_class_id' => $this->class->id,
        'status' => Student::STATUS_ACTIVE,
    ]);

    $this->sheet = app(ScoreEntryService::class)->ensureSheet(
        $this->class->id,
        $this->subject->id,
        $this->session->id,
        $this->term->id,
        $this->teacher->id,
    );

    $this->publishing = app(PublishingService::class);
});

it('moves a sheet through the full draft to published workflow', function () {
    $this->publishing->submit($this->sheet, $this->teacher);
    expect($this->sheet->refresh()->status)->toBe(ResultSheet::STATUS_SUBMITTED)
        ->and($this->sheet->submitted_at)->not->toBeNull();

    $this->publishing->approve($this->sheet, $this->admin);
    expect($this->sheet->refresh()->status)->toBe(ResultSheet::STATUS_APPROVED)
        ->and($this->sheet->approved_by)->toBe($this->admin->id);

    $this->publishing->publishSheet($this->sheet, $this->admin);
    expect($this->sheet->refresh()->status)->toBe(ResultSheet::STATUS_PUBLISHED)
        ->and($this->sheet->isLocked())->toBeTrue();

    expect(Activity::query()->where('log_name', 'result-sheet')->pluck('description')->all())
        ->toContain('submitted results', 'approved results', 'published results');
});

it('computes subject results when a sheet is submitted', function () {
    $components = AssessmentComponent::query()->ordered()->get()->keyBy('name');

    foreach ($components as $component) {
        Score::query()->create([
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'school_class_id' => $this->class->id,
            'academic_session_id' => $this->session->id,
            'term_id' => $this->term->id,
            'assessment_component_id' => $component->id,
            'score' => $component->max_score,
            'max_score' => $component->max_score,
        ]);
    }

    $this->publishing->submit($this->sheet, $this->teacher);

    $result = SubjectResult::query()
        ->where('student_id', $this->student->id)
        ->where('subject_id', $this->subject->id)
        ->firstOrFail();

    expect((float) $result->total_score)->toBe(100.0)
        ->and($result->grade)->toBe('A');
});

it('rejects invalid state transitions', function () {
    expect(fn () => $this->publishing->approve($this->sheet, $this->admin))
        ->toThrow(InvalidResultTransitionException::class);

    expect(fn () => $this->publishing->publishSheet($this->sheet, $this->admin))
        ->toThrow(InvalidResultTransitionException::class);
});

it('unlocks a published sheet with a recorded reason', function () {
    $this->publishing->submit($this->sheet, $this->teacher);
    $this->publishing->approve($this->sheet, $this->admin);
    $this->publishing->publishSheet($this->sheet, $this->admin);

    $this->publishing->unlock($this->sheet, $this->admin, 'Correction of exam marks');

    $unlocked = $this->sheet->refresh();

    expect($unlocked->status)->toBe(ResultSheet::STATUS_APPROVED)
        ->and($unlocked->isLocked())->toBeFalse()
        ->and($unlocked->unlock_reason)->toBe('Correction of exam marks')
        ->and($unlocked->unlocked_at)->not->toBeNull();

    expect(Activity::query()->where('description', 'unlocked published results')->exists())->toBeTrue();
});

it('publishes every approved sheet for a term and releases term results', function () {
    $termResult = TermResult::factory()->create([
        'student_id' => $this->student->id,
        'school_class_id' => $this->class->id,
        'academic_session_id' => $this->session->id,
        'term_id' => $this->term->id,
        'status' => TermResult::STATUS_DRAFT,
    ]);

    $this->publishing->submit($this->sheet, $this->teacher);
    $this->publishing->approve($this->sheet, $this->admin);

    $published = $this->publishing->publishTerm(
        $this->class->id,
        $this->session->id,
        $this->term->id,
        $this->admin,
    );

    expect($published)->toBe(1)
        ->and($this->sheet->refresh()->status)->toBe(ResultSheet::STATUS_PUBLISHED)
        ->and($termResult->refresh()->status)->toBe(TermResult::STATUS_PUBLISHED)
        ->and($termResult->published_at)->not->toBeNull();
});
